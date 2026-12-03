/**
 * leaflet.markercluster extends the global L, so Leaflet is made global
 * before that plugin is imported.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.L = L;

export default L;
