FROM node:24.12.0-alpine

WORKDIR /app

COPY docker/vuejs/entrypoint.development.sh /usr/local/bin/entrypoint.development.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.development.sh \
    && chmod +x /usr/local/bin/entrypoint.development.sh

EXPOSE 5173

CMD [ "sh", "/usr/local/bin/entrypoint.development.sh" ]
