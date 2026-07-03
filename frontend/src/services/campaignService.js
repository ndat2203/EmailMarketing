import axios from "axios";

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
});

export const campaignApi = {
  getAll:        (params = {}) => api.get("/campaigns", { params }),
  getById:       (id)          => api.get(`/campaigns/${id}`),
  getRecipients: (id, params = {}) => api.get(`/campaigns/${id}/recipients`, { params }),
  getProgress:   (id)          => api.get(`/campaigns/${id}/progress`),
  create:        (data)        => api.post("/campaigns", data),
  send:          (id)          => api.post(`/campaigns/${id}/send`),
  pause:         (id)          => api.post(`/campaigns/${id}/pause`),
  getCustomers:  (params = {}) => api.get("/customers", { params }),
};
