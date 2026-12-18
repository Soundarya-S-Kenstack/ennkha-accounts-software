import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  base: './',
  plugins: [react()],
  server: {
    port: 5174,
    strictPort: true,
    proxy: {
      '/api': {
        target: 'http://localhost/ennkhaadmin/admin',
        changeOrigin: true,
      },
      '/files': {
        target: 'http://localhost/ennkhaadmin/admin',
        changeOrigin: true,
      },
      '/uploads': {
        target: 'http://localhost/ennkhaadmin/admin',
        changeOrigin: true,
      },
    },
  },
  build: {
    outDir: '../public',
    emptyOutDir: true,
  },
});
