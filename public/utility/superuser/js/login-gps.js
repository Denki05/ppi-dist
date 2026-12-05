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

window.checkDailyGpsAccess = function (statusUrl, captureUrl) {
  var lastCheckedKey = '';
  var checking = false;
  var csrf = document.querySelector('meta[name="csrf-token"]').content;

  function check() {
    var timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    var today = new Date();
    var localDate = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
    var checkKey = timezone + ':' + localDate;
    if (checking || lastCheckedKey === checkKey) return;
    checking = true;

    fetch(statusUrl + '?device_timezone=' + encodeURIComponent(timezone), {credentials: 'same-origin'})
      .then(function (response) {
        if (!response.ok) throw new Error('Daily GPS status unavailable');
        return response.json();
      })
      .then(function (status) {
        if (!status.needs_capture) {
          lastCheckedKey = checkKey;
          return null;
        }

        return window.collectLoginGps().then(function (payload) {
          return fetch(captureUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
          }).then(function (response) {
            if (response.ok) lastCheckedKey = checkKey;
          });
        });
      })
      .catch(function () {})
      .then(function () {
        checking = false;
      });
  }

  check();
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) check();
  });
  window.addEventListener('focus', check);
  window.addEventListener('pointerdown', check, {passive: true});
  window.addEventListener('keydown', check);
};
