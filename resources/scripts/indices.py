"""Usage: indices.py <ndvi|evi|ndii> <polygon_json> [date1 date2]"""
import datetime
import json
import os
import sys

import ee

VIS = {
    'ndvi': {'min': -0.2, 'max': 0.8, 'palette': ['blue', 'cyan', 'green', 'yellow', 'red']},
    'evi': {'min': -1, 'max': 1, 'palette': ['blue', 'white', 'green']},
    'ndii': {'min': -1, 'max': 1, 'palette': ['brown', 'white', 'green']},
}


def init():
    project = os.environ.get('GEE_PROJECT', 'ee-ventador')
    account = os.environ.get('GEE_SERVICE_ACCOUNT')
    key_file = os.environ.get('GEE_KEY_FILE')
    if account and key_file:
        ee.Initialize(ee.ServiceAccountCredentials(account, key_file), project=project)
    else:  # local development: uses credentials from `earthengine authenticate`
        ee.Initialize(project=project)


def prepare(image):
    scl = image.select('SCL')
    # drop cloud shadow (3), clouds (8, 9) and cirrus (10)
    clear = scl.neq(3).And(scl.neq(8)).And(scl.neq(9)).And(scl.neq(10))
    return image.updateMask(clear).divide(10000)  # reflectance, required by EVI


def compute(index, polygon, end_date):
    end = datetime.date.fromisoformat(end_date)
    start = end - datetime.timedelta(days=30)
    collection = (ee.ImageCollection('COPERNICUS/S2_SR_HARMONIZED')
                  .filterBounds(polygon)
                  .filterDate(start.isoformat(), (end + datetime.timedelta(days=1)).isoformat())
                  .filter(ee.Filter.lt('CLOUDY_PIXEL_PERCENTAGE', 10)))
    if collection.size().getInfo() == 0:
        raise ValueError(f'No clear image in the 30 days before {end_date}')
    image = collection.map(prepare).median()

    if index == 'ndvi':
        result = image.normalizedDifference(['B8', 'B4'])
    elif index == 'ndii':
        result = image.normalizedDifference(['B8', 'B11'])
    else:
        result = image.expression(
            '2.5 * (NIR - RED) / (NIR + 6 * RED - 7.5 * BLUE + 1)',
            {'NIR': image.select('B8'), 'RED': image.select('B4'), 'BLUE': image.select('B2')})
    return result.rename(index).clip(polygon)


def tile_url(image, index):
    return image.getMapId(VIS[index])['tile_fetcher'].url_format


def main():
    index, coordinates, *dates = sys.argv[1:]
    if index not in VIS or len(dates) not in (0, 2):
        raise ValueError('Invalid arguments')
    init()
    polygon = ee.Geometry.Polygon(json.loads(coordinates))

    if dates:
        return {f'tile_url_date{n}': tile_url(compute(index, polygon, d), index)
                for n, d in enumerate(dates, 1)}

    image = compute(index, polygon, datetime.date.today().isoformat())
    mean = image.reduceRegion(ee.Reducer.mean(), polygon, 10).get(index).getInfo()
    return {'tile_url': tile_url(image, index), 'avg_value': mean}


if __name__ == '__main__':
    try:
        print(json.dumps(main()))
    except Exception as e:
        print(json.dumps({'error': str(e)}))
        sys.exit(1)
