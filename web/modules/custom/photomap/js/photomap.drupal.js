/**
 * @file
 * Extends Drupal.Leaflet.prototype.create_point for photomap markers.
 */
(function (Drupal) {
  'use strict';

  if (!Drupal.Leaflet || !Drupal.Leaflet.prototype.create_point) {
    return;
  }

  // Keep a reference to the original Leaflet module method.
  const originalCreatePoint = Drupal.Leaflet.prototype.create_point;

  /**
   * Wraps Leaflet's create_point to add zIndexOffset and targetUrl click handling.
   *
   * @param {Object} marker
   *   The Marker definition.
   *
   * @returns {L.Layer}
   *   The Leaflet marker layer.
   */
  Drupal.Leaflet.prototype.create_point = function (marker) {
    // 1. Let the core Leaflet module create the marker with all its latest logic.
    const lMarker = originalCreatePoint.call(this, marker);

    // 2. Apply zIndexOffset if present (supported on L.Marker instances).
    if (marker.zIndexOffset && typeof lMarker.setZIndexOffset === 'function') {
      lMarker.setZIndexOffset(Number(marker.zIndexOffset));
    }

    // 3. Navigate to targetUrl on marker click.
    if (marker.targetUrl && lMarker && typeof lMarker.on === 'function') {
      lMarker.on('click', function () {
        window.location.assign(marker.targetUrl);
      });
    }

    return lMarker;
  };
})(Drupal);
