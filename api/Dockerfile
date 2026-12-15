FROM node:22-alpine

RUN apk add --no-cache python3 make g++

WORKDIR /app

RUN mkdir -p /app/data && chown -R node:node /app

COPY --chown=node:node package*.json ./

USER node
RUN npm install

COPY --chown=node:node . .

EXPOSE 3333

CMD ["npm", "run", "dev"]
