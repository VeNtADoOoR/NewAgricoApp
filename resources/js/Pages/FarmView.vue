<template>
  <div class="container mx-auto bg-green-100" style="width: 100%;">
    <AuthNavBar />
    <div class="flex flex-nowrap justify-between items-start py-4">
      <div class="flex flex-col ml-4">
        <button class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-500 transition duration-200 mb-2"
          @click="showNDVILayer" :disabled="NdviLoading">
          <span v-if="NdviLoading"
            class="spinner-border animate-spin inline-block w-4 h-4 border-2 border-t-transparent rounded-full"></span>
          <span v-if="!NdviLoading">Show NDVI Layer</span>
        </button>
        <button class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-500 transition duration-200 my-2"
          @click="showEVILayer" :disabled="EviLoading">
          <span v-if="EviLoading"
            class="spinner-border animate-spin inline-block w-4 h-4 border-2 border-t-transparent rounded-full"></span>
          <span v-if="!EviLoading">Show EVI Layer</span>
        </button>
        <button class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-500 transition duration-200 my-2"
          @click="showNDIILayer" :disabled="NdiiLoading">
          <span v-if="NdiiLoading"
            class="spinner-border animate-spin inline-block w-4 h-4 border-2 border-t-transparent rounded-full"></span>
          <span v-if="!NdiiLoading">Show NDII Layer</span>
        </button>
        <a :href="`/farm-compare/${farmId}`"
          class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-500 transition duration-200 my-2 text-center">
          <button>
            Compare
          </button>
        </a>
      </div>

      <div class="w-1/2 mr-4">
        <div id="map" class="leaflet-container" style="height: 600px; border: 1rem solid green;"></div>
      </div>

      <!-- Legend Container -->
      <div class="flex-shrink-0 w-1/4">
        <p v-if="errorMessage" role="alert" class="bg-red-100 text-red-700 p-4 rounded shadow-lg mb-4">{{ errorMessage }}</p>
        <div class="bg-white p-4 rounded shadow-lg" v-if="ndviLayerVisible || eviLayerVisible || ndiiLayerVisible">
          <h3 class="font-bold mb-2" v-if="ndviLayerVisible">NDVI Legend</h3>
          <h3 class="font-bold mb-2" v-if="eviLayerVisible">EVI Legend</h3>
          <h3 class="font-bold mb-2" v-if="ndiiLayerVisible">NDII Legend</h3>

          <!-- NDVI Legend -->
          <div v-if="ndviLayerVisible">
            <div class="flex items-center mb-2">
              <!-- Gradient Bar for NDVI -->
              <div class="w-full h-4" style="background: linear-gradient(to right, blue, cyan, green, yellow, red);">
              </div>
            </div>
            <div class="flex justify-between mt-1" id="ndvi">
              <span>Low</span>
              <span>Moderate</span>
              <span>Healthy</span>
              <span>Very Healthy</span>
              <span>Extremely Healthy</span>
            </div>
            <div class="flex my-4">
              <p>The normalized difference vegetation index is : <strong>{{ avgNdviValue }}</strong> </p>
            </div>
            <!-- Descriptions based on the NDVI value + recommandations-->
            <div class="flex mb-4">
              <p v-if="avgNdviValue <= 0">
                The area you're viewing has little to no vegetation, possibly bare soil or water.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Consider planting cover crops to reduce erosion and improve soil fertility.</li>
                <li>Ensure proper water management to prevent waterlogging or drought conditions.</li>
                <li>Test soil for nutrient levels to identify deficiencies before planting.</li>
              </ul>
              </p>

              <p v-else-if="avgNdviValue > 0 && avgNdviValue <= 0.2">
                This zone has sparse vegetation or crops under stress. The soil may be exposed, or the crops are not
                growing well.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Check irrigation levels and improve water supply if necessary.</li>
                <li>Apply appropriate fertilizers to address any nutrient deficiencies.</li>
                <li>Examine crops for pests or diseases and apply treatments if needed.</li>
                <li>Consider replanting or adjusting crop types for better growth conditions.</li>
              </ul>
              </p>

              <p v-else-if="avgNdviValue > 0.2 && avgNdviValue <= 0.5">
                The vegetation here is moderately dense, indicating healthy but not optimal crop growth.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Maintain regular irrigation and fertilization to support further growth.</li>
                <li>Monitor for early signs of pests or diseases and treat them promptly.</li>
                <li>Ensure balanced soil nutrients by conducting regular soil tests.</li>
                <li>Optimize planting density to improve crop uniformity and yield.</li>
              </ul>
              </p>

              <p v-else-if="avgNdviValue > 0.5 && avgNdviValue <= 0.7">
                You're looking at an area with healthy, thriving vegetation. The crops are growing well.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Continue current farming practices to maintain good growth.</li>
                <li>Apply fertilizers as needed to keep crops nourished.</li>
                <li>Monitor for any pests or diseases, even in healthy crops.</li>
                <li>Consider using precision farming tools to maximize yield efficiency.</li>
              </ul>
              </p>

              <p v-else-if="avgNdviValue > 0.7">
                This zone has extremely healthy and dense vegetation, indicating optimal growth conditions.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Focus on maintaining soil health by rotating crops and applying organic matter.</li>
                <li>Monitor for diseases, as dense crops may attract fungal infections or pests.</li>
                <li>Ensure adequate water supply without overwatering to prevent root rot.</li>
                <li>Prepare for harvesting or additional care to sustain the crop’s health.</li>
              </ul>
              </p>

            </div>
          </div>

          <!-- EVI Legend -->
          <div v-if="eviLayerVisible">
            <div class="flex items-center mb-2">
              <!-- Gradient Bar for EVI -->
              <div class="w-full h-4" style="background: linear-gradient(to right, blue, white, green);"></div>
            </div>
            <div class="flex justify-between mt-1" id="evi">
              <span>Low Vegetation</span>
              <span>Moderate Vegetation</span>
              <span>High Vegetation</span>
            </div>
            <div class="flex my-4">
              <p>The enhanced vegetation index is : <strong>{{ avgEviValue }}</strong> </p>
            </div>

            <div class="flex mb-4">
              <p v-if="avgEviValue < 0">
                The area you're viewing has very low vegetation health, possibly indicating stressed vegetation or
                barren land.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Monitor for signs of vegetation stress and take necessary actions.</li>
                <li>Consider irrigation and soil amendments to improve conditions.</li>
                <li>Evaluate crop variety suitability for the area.</li>
              </ul>
              </p>

              <p v-else-if="avgEviValue >= 0 && avgEviValue < 0.1">
                This zone shows low vegetation health, indicating potential stress in crops.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Assess water availability and improve irrigation practices.</li>
                <li>Consider soil testing to identify nutrient deficiencies.</li>
                <li>Monitor for drought conditions and implement preventative measures.</li>
              </ul>
              </p>

              <p v-else-if="avgEviValue >= 0.1 && avgEviValue < 0.3">
                The vegetation here exhibits moderate health, indicating adequate but not optimal growth.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Continue regular irrigation and consider using mulch to retain soil moisture.</li>
                <li>Ensure proper nutrient management through fertilization.</li>
                <li>Monitor for early signs of pests or diseases.</li>
              </ul>
              </p>

              <p v-else-if="avgEviValue >= 0.3 && avgEviValue < 0.5">
                You're looking at an area with good vegetation health, suggesting well-watered crops.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Maintain current irrigation practices to support optimal growth.</li>
                <li>Regularly monitor for potential pest or disease outbreaks.</li>
                <li>Consider implementing precision agriculture techniques to enhance yield.</li>
              </ul>
              </p>

              <p v-else-if="avgEviValue >= 0.5">
                This zone shows very high vegetation health, indicating lush and thriving vegetation.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Ensure water management practices prevent overwatering.</li>
                <li>Continue monitoring soil health and apply organic amendments as needed.</li>
                <li>Prepare for harvesting while ensuring proper management to maintain crop health.</li>
              </ul>
              </p>
            </div>

          </div>

          <!-- NDII Legend -->
          <div v-if="ndiiLayerVisible">
            <div class="flex items-center mb-2">
              <!-- Gradient Bar for NDII -->
              <div class="w-full h-4" style="background: linear-gradient(to right, brown, white, green);"></div>
            </div>
            <div class="flex justify-between mt-1" id="ndii">
              <span>Dry</span>
              <span>Moderate</span>
              <span>Wet</span>
            </div>
            <div class="flex my-4">
              <p> The Normalized Difference Infrared Index is : <strong>{{ avgNdiiValue }}</strong> </p>
            </div>

            <div class="flex mb-4">
              <p v-if="avgNdiiValue < 0">
                The area you're viewing has very low moisture content, possibly indicating dry, barren land or stressed
                vegetation.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Monitor for water stress in crops or vegetation.</li>
                <li>Consider irrigation to support plant growth.</li>
                <li>Evaluate soil health and amend as needed to improve moisture retention.</li>
              </ul>
              </p>

              <p v-else-if="avgNdiiValue >= 0 && avgNdiiValue < 0.1">
                This zone shows low moisture levels, indicating potential stress in vegetation or bare soil.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Assess water availability and improve irrigation practices.</li>
                <li>Apply appropriate fertilizers to address any nutrient deficiencies.</li>
                <li>Monitor for drought conditions and take preventative measures.</li>
              </ul>
              </p>

              <p v-else-if="avgNdiiValue >= 0.1 && avgNdiiValue < 0.3">
                The vegetation here exhibits moderate moisture levels, indicating healthy but not optimal
                growth.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Continue regular irrigation and consider mulching to retain soil moisture.</li>
                <li>Conduct soil tests to ensure nutrient levels are adequate.</li>
                <li>Monitor for early signs of pest infestations or diseases.</li>
              </ul>
              </p>

              <p v-else-if="avgNdiiValue >= 0.3 && avgNdiiValue < 0.5">
                You're looking at an area with healthy moisture content, suggesting well-watered vegetation.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Maintain current irrigation practices to support optimal growth.</li>
                <li>Monitor for any potential pest or disease outbreaks.</li>
                <li>Consider using precision agriculture techniques to enhance yield.</li>
              </ul>
              </p>

              <p v-else-if="avgNdiiValue >= 0.5">
                This zone has high moisture content, indicating lush and healthy vegetation.<br><br>
                <strong>Recommendations:</strong>
              <ul>
                <li>Ensure water management practices prevent overwatering.</li>
                <li>Continue monitoring soil health and apply organic matter as needed.</li>
                <li>Prepare for harvesting while maintaining crop health through proper management.</li>
              </ul>
              </p>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</template>


<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet.gridlayer.googlemutant';
import AuthNavBar from '@/Components/AuthNavBar.vue';

const googleMapsKey = ''; // Your Google Maps API key
const map = ref(null);
const coordinates = ref([]);
const farmId = ref(null); // Ref to store the farm ID
const ndviLayer = ref(null); // Store NDVI layer reference
const eviLayer = ref(null); // Store EVI layer reference
const ndiiLayer = ref(null); // Store NDII layer reference
const ndviLayerVisible = ref(false); // Track if NDVI layer is visible
const eviLayerVisible = ref(false);
const ndiiLayerVisible = ref(false); // Track if NDII layer is visible
const errorMessage = ref(''); // Shown to the user when a layer fails to load

const showError = (error, index) => {
  console.error(`Error fetching ${index} layer:`, error);
  errorMessage.value = error.response?.data?.error ?? `Could not load the ${index} layer. Please try again.`;
};
const NdviLoading = ref(false); // Track NDVI loading state
const EviLoading = ref(false); // Track EVI loading state
const NdiiLoading = ref(false); // Track NDII loading state
const avgNdviValue = ref(null);
const avgNdiiValue = ref(null);
const avgEviValue = ref(null);

const getFarmIdFromUrl = () => {
  const url = new URL(window.location.href);
  return url.pathname.split('/').pop(); // Get the last part of the URL
};

const fetchFarmZoneData = async (id) => {
  try {
    const response = await axios.get(`/api/farm-zone/${id}`);
    const rawCoordinates = response.data.coordinates;

    // Convert coordinates to [latitude, longitude]
    coordinates.value = convertCoordinates(rawCoordinates);
    initializeMap();
  } catch (error) {
    console.error('Error fetching farm zone data:', error);
  }
};

const convertCoordinates = (coords) => {
  return coords[0].map(coord => [coord[1], coord[0]]);
};

const initializeMap = () => {
  if (map.value) {
    map.value.remove();
  }

  map.value = L.map('map', {
    center: [30.427755, -9.598107],
    zoom: 11,
    zoomControl: false,
    scrollWheelZoom: false,
    doubleClickZoom: false,
    touchZoom: false,
    dragging: false
  });

  L.gridLayer.googleMutant({
    type: 'satellite',
    maxZoom: 18,
    key: googleMapsKey
  }).addTo(map.value);

  if (coordinates.value && coordinates.value.length) {
    const polygon = L.polygon(coordinates.value, { color: 'red', fillOpacity: 0, weight: 3 }).addTo(map.value);
    map.value.fitBounds(polygon.getBounds());
  }
};

// Show NDVI Layer Button Handler
const showNDVILayer = async () => {
  NdviLoading.value = true; // Start loading
  errorMessage.value = '';
  try {
    const response = await axios.get(`/api/farm-zone/${farmId.value}/ndvi`);
    const ndviTileUrl = response.data.tileUrl;
    let avgNdvi = response.data.avg_ndvi_value;
    // Round to 2 decimal places
    avgNdvi = parseFloat(avgNdvi).toFixed(2); // This will return a string, but it's rounded to 2 decimal places
    avgNdviValue.value = avgNdvi;

    // Remove existing layers if any
    if (ndviLayer.value) {
      map.value.removeLayer(ndviLayer.value);
    }
    if (eviLayer.value) {
      map.value.removeLayer(eviLayer.value);
      eviLayerVisible.value = false; // Hide EVI layer legend
    }
    if (ndiiLayer.value) {
      map.value.removeLayer(ndiiLayer.value);
      ndiiLayerVisible.value = false; // Hide NDII layer legend
    }

    // Add NDVI layer to the map
    ndviLayer.value = L.tileLayer(ndviTileUrl, {
      opacity: 0.8,
      attribution: 'NDVI Layer'
    }).addTo(map.value);

    ndviLayerVisible.value = true; // Show NDVI layer legend
  } catch (error) {
    showError(error, 'NDVI');
  } finally {
    NdviLoading.value = false; // End loading
  }
};

// Show EVI Layer Button Handler
const showEVILayer = async () => {
  EviLoading.value = true; // Start loading
  errorMessage.value = '';
  try {
    const response = await axios.get(`/api/farm-zone/${farmId.value}/evi`);
    const eviTileUrl = response.data.tileUrl;


    let avgEvi = response.data.avg_evi_value;
    // Round to 2 decimal places
    avgEvi = parseFloat(avgEvi).toFixed(2); // This will return a string, but it's rounded to 2 decimal places
    avgEviValue.value = avgEvi;

    // Remove existing layers if any
    if (ndviLayer.value) {
      map.value.removeLayer(ndviLayer.value);
      ndviLayerVisible.value = false; // Hide NDVI layer legend
    }
    if (eviLayer.value) {
      map.value.removeLayer(eviLayer.value);
    }
    if (ndiiLayer.value) {
      map.value.removeLayer(ndiiLayer.value);
      ndiiLayerVisible.value = false; // Hide NDII layer legend
    }

    // Add EVI layer to the map
    eviLayer.value = L.tileLayer(eviTileUrl, {
      opacity: 0.8,
      attribution: 'EVI Layer'
    }).addTo(map.value);

    eviLayerVisible.value = true; // Show EVI layer legend
  } catch (error) {
    showError(error, 'EVI');
  } finally {
    EviLoading.value = false; // End loading
  }
};

// Show NDII Layer Button Handler
const showNDIILayer = async () => {
  NdiiLoading.value = true; // Start loading
  errorMessage.value = '';
  try {
    const response = await axios.get(`/api/farm-zone/${farmId.value}/ndii`);
    const ndiiTileUrl = response.data.tileUrl;

    let avgNdii = response.data.avg_ndii_value;
    // Round to 2 decimal places
    avgNdii = parseFloat(avgNdii).toFixed(2); // This will return a string, but it's rounded to 2 decimal places
    avgNdiiValue.value = avgNdii;

    // Remove existing layers if any
    if (ndviLayer.value) {
      map.value.removeLayer(ndviLayer.value);
      ndviLayerVisible.value = false; // Hide NDVI layer legend
    }
    if (eviLayer.value) {
      map.value.removeLayer(eviLayer.value);
      eviLayerVisible.value = false; // Hide EVI layer legend
    }
    if (ndiiLayer.value) {
      map.value.removeLayer(ndiiLayer.value);
    }

    // Add NDII layer to the map
    ndiiLayer.value = L.tileLayer(ndiiTileUrl, {
      opacity: 0.8,
      attribution: 'NDII Layer'
    }).addTo(map.value);

    ndiiLayerVisible.value = true; // Show NDII layer legend
  } catch (error) {
    showError(error, 'NDII');
  } finally {
    NdiiLoading.value = false; // End loading
  }
};

onMounted(() => {
  farmId.value = getFarmIdFromUrl();
  fetchFarmZoneData(farmId.value);
});
</script>


<style scoped>
.spinner-border {
  border-width: 0.2em;
  border-color: rgba(0, 0, 0, 0.1);
}

#ndvi {
  font-size: 12px;
}

#evi {
  font-size: 12px;
}

#ndii {
  font-size: 12px;
}
</style>
