# Micro-ecommerce Messaging

Shared RabbitMQ publisher/consumer library used by Laravel microservices (Phase 18).

## Install (path repository)

In each service `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../../shared/php/messaging",
      "options": { "symlink": false }
    }
  ],
  "require": {
    "micro-ecommerce/messaging": "*"
  }
}
```

## Usage

```php
use MicroEcommerce\Messaging\AmqpPublisher;
use MicroEcommerce\Messaging\RabbitConfig;

$publisher = new AmqpPublisher(RabbitConfig::fromEnvironment());
$publisher->publishEvent('OrderCreated', ['order_id' => $id]);
```

```php
use MicroEcommerce\Messaging\AmqpConsumer;
use MicroEcommerce\Messaging\RabbitConfig;

$consumer = new AmqpConsumer(RabbitConfig::fromEnvironment());
$consumer->consume(function (array $envelope): void {
    // handle $envelope
});
```

## Tests

```bash
cd shared/php/messaging
composer install
php vendor/bin/phpunit
```
