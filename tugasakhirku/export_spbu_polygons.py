import osmnx as ox
import geopandas as gpd

place_name = "Kendari, Sulawesi Tenggara, Indonesia"
print("Mengunduh Polygon SPBU dari OSM...")
tags_fuel = {'amenity': 'fuel'}
try:
    fuel_gdf = ox.features_from_place(place_name, tags=tags_fuel)
except AttributeError:
    fuel_gdf = ox.geometries_from_place(place_name, tags=tags_fuel)

# Some might be points, buffer them slightly for visualization
fuel_gdf['geometry'] = fuel_gdf['geometry'].apply(lambda geom: geom.buffer(0.0003) if geom.geom_type == 'Point' else geom)

# Select only necessary columns to avoid GeoJSON errors with lists/dicts
fuel_gdf = fuel_gdf[['geometry', 'name']]

fuel_gdf.to_file("spbu_polygons.geojson", driver="GeoJSON")
print("Tersimpan di spbu_polygons.geojson")
