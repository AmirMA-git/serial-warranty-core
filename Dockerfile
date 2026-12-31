FROM php:8.3-cli-alpine
WORKDIR /app
COPY src/ src/
COPY public/ public/
COPY tests/ tests/
RUN php -d zend.assertions=1 tests/SerialEngineTest.php
EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
