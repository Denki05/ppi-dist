window.collectLoginGps = function () {
    var payload = {
      device_timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || '',
      location_status: 'unavailable',
      latitude: '',
      longitude: '',
      accuracy_meters: '',
      location_captured_at: ''
    };
  
    return new Promise(function (resolve) {
      if (!navigator.geolocation) {
        payload.location_status = 'unsupported';
        resolve(payload);
        return;
      }
  
      navigator.geolocation.getCurrentPosition(function (position) {
        payload.location_status = 'available';
        payload.latitude = position.coords.latitude;
        payload.longitude = position.coords.longitude;
        payload.accuracy_meters = position.coords.accuracy;
        payload.location_captured_at = new Date(position.timestamp).toISOString();
        resolve(payload);
      }, function (error) {
        payload.location_status = error.code === 1 ? 'denied' : (error.code === 3 ? 'timeout' : 'unavailable');
        resolve(payload);
      }, {
        enableHighAccuracy: true,
        maximumAge: 0,
        timeout: 8000
      });
    });
  };
  
  window.prepareLoginGps = function (form) {
    return window.collectLoginGps().then(function (payload) {
      Object.keys(payload).forEach(function (key) {
        form.find('[name="' + key + '"]').val(payload[key]);
      });
    });
  };
  
  window.prepareSsoLoginGps = function (url) {
    return window.collectLoginGps().then(function (payload) {
      return fetch(document.querySelector('meta[name="login-location-url"]').content, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
      }).catch(function () {}).then(function () {
        window.location.assign(url);
      });
    });
  };
  