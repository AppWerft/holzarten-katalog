// node_modules/@googlemaps/polyline-codec/dist/index.esm.js
var decode = function(encodedPath, precision) {
  if (precision === void 0) {
    precision = 5;
  }
  var factor = Math.pow(10, precision);
  var len = encodedPath.length;
  var path = new Array(Math.floor(encodedPath.length / 2));
  var index = 0;
  var lat = 0;
  var lng = 0;
  var pointIndex = 0;
  for (; index < len; ++pointIndex) {
    var result = 1;
    var shift = 0;
    var b = void 0;
    do {
      b = encodedPath.charCodeAt(index++) - 63 - 1;
      result += b << shift;
      shift += 5;
    } while (b >= 31);
    lat += result & 1 ? ~(result >> 1) : result >> 1;
    result = 1;
    shift = 0;
    do {
      b = encodedPath.charCodeAt(index++) - 63 - 1;
      result += b << shift;
      shift += 5;
    } while (b >= 31);
    lng += result & 1 ? ~(result >> 1) : result >> 1;
    path[pointIndex] = [lat / factor, lng / factor];
  }
  path.length = pointIndex;
  return path;
};
export {
  decode
};
