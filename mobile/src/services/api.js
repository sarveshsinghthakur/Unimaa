import axios from 'axios';

// Assuming local testing with a device/emulator pointing to the local Laravel backend
const API_URL = 'http://localhost:8000/api';
// In Android emulator, it would be http://10.0.2.2:8000/api

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Mocked Auth Token for the test
const MOCK_TOKEN = '1|abc123';

api.interceptors.request.use((config) => {
  config.headers.Authorization = `Bearer ${MOCK_TOKEN}`;
  return config;
});

export const getFeed = async (page = 1) => {
  // In a real app, we'd uncomment the call
  // const response = await api.get(`/feed?page=${page}`);
  // return response.data;
  
  // Mock data for UI demonstration
  return new Promise((resolve) => {
    setTimeout(() => {
      resolve({
        data: Array.from({ length: 10 }).map((_, i) => ({
          id: i + (page * 10),
          content: "This is a real connection post. Feeling authentic today! " + (i + (page * 10)),
          created_at: new Date(Date.now() - Math.random() * 100000000).toISOString(),
          reaction_count: Math.floor(Math.random() * 50),
          has_reacted: Math.random() > 0.5,
          user: {
            name: "User " + Math.floor(Math.random() * 100),
            avatar_url: null
          }
        }))
      });
    }, 1000);
  });
};

export const searchPosts = async (query) => {
  // const response = await api.get(`/search?q=${query}`);
  // return response.data;
  return new Promise((resolve) => {
    setTimeout(() => {
      resolve({
        data: Array.from({ length: 5 }).map((_, i) => ({
          id: i * 100,
          content: `Search result for ${query}: This post matched your query semantically.`,
          created_at: new Date().toISOString(),
          reaction_count: 5,
          has_reacted: false,
          user: {
            name: "Search Result User " + i,
            avatar_url: null
          }
        }))
      });
    }, 500);
  });
};

export const createInteraction = async (postId, type) => {
  // await api.post('/interactions', { post_id: postId, type });
  return true;
};

export default api;
