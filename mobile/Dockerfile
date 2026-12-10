FROM node:22-bookworm-slim

WORKDIR /app

COPY package*.json ./
RUN npm ci --no-audit --no-fund

COPY . .

ENV EXPO_DEVTOOLS_LISTEN_ADDRESS=0.0.0.0

EXPOSE 8082

# node_modules lives in a named volume (see compose.yml), which would keep
# stale packages after package.json changes: install on every start.
CMD ["sh", "-c", "npm install --no-audit --no-fund && npx expo start --port 8082"]
