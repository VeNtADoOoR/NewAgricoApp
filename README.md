# NewAgricoApp

Web application for precision agriculture and crop management that combines interactive map selection, satellite-derived vegetation indices, anomaly detection, and AI-driven recommendations to support farm monitoring and decision-making.

---

## Overview

By selecting a farm plot or area of interest on an interactive map, users can inspect crop and field conditions through remote-sensing indices and receive actionable guidance when anomalies or stress patterns appear.

### Key Capabilities
- **Interactive Field Selection:** Identify target zones or plots directly on a map interface.
- **Vegetation & Moisture Indices:** Compute and visualize:
  - **NDVI** (Normalized Difference Vegetation Index)
  - **EVI** (Enhanced Vegetation Index)
  - **NDII** (Normalized Difference Infrared Index)
- **Anomaly Detection:** Flag irregular patterns or potential crop/field issues across monitored areas.

---

## Tech Stack

- **Frontend:** Vue.js, Tailwind CSS, Leaflet
- **Backend & Database:** Laravel, MySQL
- **Geospatial & Data / AI Processing:** Python, Google Earth Engine (GEE)
