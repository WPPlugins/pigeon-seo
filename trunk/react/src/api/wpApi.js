import axios from 'axios';

const getBaseUrl = () => {
  if (typeof window !== 'undefined' && window.seopigeonData?.restUrl) {
    return window.seopigeonData.restUrl;
  }
  return '/wp-json/seopigeon/v1/';
};

const getNonce = () => {
  if (typeof window !== 'undefined' && window.seopigeonData?.nonce) {
    return window.seopigeonData.nonce;
  }
  return '';
};

const api = axios.create({
  headers: {
    'Content-Type': 'application/json',
  },
});

// Add nonce to every request
api.interceptors.request.use((config) => {
  const nonce = getNonce();
  if (nonce) {
    config.headers['X-WP-Nonce'] = nonce;
  }
  return config;
});

// Add axios interceptors for error handling
api.interceptors.response.use(
  (response) => response,
  (error) => {
    // Handle 401 Unauthorized
    if (error.response?.status === 401) {
      console.error('Session expired. Please log in again.');
      // Don't use alert - let components handle this gracefully
    }
    // Handle 403 Forbidden
    else if (error.response?.status === 403) {
      console.error('Permission denied.');
      // Don't use alert - let components handle this gracefully
    }
    // Handle network errors
    else if (error.code === 'ECONNABORTED' || !error.response) {
      console.error('Network error. Please check your connection.');
      // Don't use alert - let components handle this gracefully
    }
    // Handle other errors
    else {
      console.error('API Error:', error.response?.data?.message || error.message);
    }
    return Promise.reject(error);
  }
);

// Credits API
export const getCredits = async (params = {}) => {
  const response = await api.get(`${getBaseUrl()}credits`, { params });
  return response.data;
};
