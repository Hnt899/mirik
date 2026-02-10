/**
 * PM2 конфигурация для фронтенда
 * Использование: pm2 start ecosystem.config.js
 */
module.exports = {
  apps: [
    {
      name: 'frontend-server',
      script: 'npm',
      args: 'run dev',
      cwd: './',
      interpreter: 'none',
      instances: 1,
      autorestart: true,
      watch: false,
      max_memory_restart: '1G',
      env: {
        NODE_ENV: 'development',
        PORT: 5173,
      },
      error_file: './logs/pm2-error.log',
      out_file: './logs/pm2-out.log',
      log_date_format: 'YYYY-MM-DD HH:mm:ss Z',
      merge_logs: true,
    },
  ],
}
