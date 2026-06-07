const API_URL = 'http://localhost:3000';

async function request(path, token, options = {}) {
  const response = await fetch(`${API_URL}${path}`, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...options.headers,
    },
  });

  if (!response.ok) {
    const body = await response.json().catch(() => null);
    const message = body?.error?.message || body?.message || `Ошибка запроса ${response.status}`;
    throw new Error(Array.isArray(message) ? message.join(', ') : message);
  }

  return response.json();
}

export const api = {
  login: (email, password) =>
    request('/auth/login', undefined, {
      method: 'POST',
      body: JSON.stringify({ email, password }),
    }),
  register: (name, email, password, age) =>
    request('/auth/register', undefined, {
      method: 'POST',
      body: JSON.stringify({ name, email, password, age }),
    }),
  users: (token) => request('/users', token),
  createUser: (token, body) =>
    request('/users', token, { method: 'POST', body: JSON.stringify(body) }),
  brigades: (token) => request('/brigades', token),
  workers: (token) => request('/workers', token),
  createWorker: (token, body) =>
    request('/workers', token, { method: 'POST', body: JSON.stringify(body) }),
  shifts: (token) => request('/shifts', token),
  createShift: (token, body) =>
    request('/shifts', token, { method: 'POST', body: JSON.stringify(body) }),
  tasks: (token) => request('/tasks', token),
  createTask: (token, body) =>
    request('/tasks', token, { method: 'POST', body: JSON.stringify(body) }),
  completeTask: (token, id) =>
    request(`/tasks/${id}/complete`, token, { method: 'POST' }),
  summary: (token) => request('/stats/summary', token),
  schedule: (token) => request('/stats/worker-schedule', token),
  workload: (token) => request('/stats/shift-workload', token),
};
