// Service worker disabled for development
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', () => self.clients.claim());
self.addEventListener('fetch', () => { /* Do nothing, let browser handle fetch */ });
