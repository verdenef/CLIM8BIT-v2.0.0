/** The [TAG] prefix tells ErrorBanner which kind of problem to show. */
async function getJson(url: string, city?: string) {
  let response: Response;
  try {
    response = await fetch(url, { headers: { Accept: 'application/json' } });
  } catch {
    throw new Error('[NETWORK_ERROR] Network connection error. Please check your internet connection.');
  }

  if (response.ok) return response.json();

  if (response.status === 404) throw new Error(`[CITY_ERROR] City not found: ${city ?? 'your location'}`);
  if (response.status === 400) throw new Error(`[CITY_ERROR] Invalid city: ${city ?? 'your location'}`);
  if (response.status === 429) throw new Error('[SERVICE_ERROR] Too many requests. Please wait a minute and try again.');
  throw new Error('[SERVICE_ERROR] Weather service unavailable. Please try again later.');
}

export function getWeather(city: string) {
  return getJson(`/weather-proxy?city=${encodeURIComponent(city.trim())}`, city);
}

export function getWeatherByCoords(lat: number, lon: number) {
  return getJson(`/weather-proxy?lat=${lat}&lon=${lon}`);
}

export function getForecast(city: string) {
  return getJson(`/forecast-proxy?city=${encodeURIComponent(city.trim())}`, city);
}

/** Gives up after 8 seconds, so an unanswered permission prompt does not block the page. */
export function getCurrentLocation(): Promise<{ lat: number; lon: number }> {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('Geolocation not supported'));
      return;
    }

    setTimeout(() => reject(new Error('Finding your location took too long. Please try again.')), 8000);
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => resolve({ lat: coords.latitude, lon: coords.longitude }),
      reject,
    );
  });
}
