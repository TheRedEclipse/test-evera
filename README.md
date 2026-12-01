# Расчёт стоимости страховки ВЗР

Symfony 8.1, PHP 8.4. Hexagonal architecture + DDD.

## Запуск

1. Поднять контейнеры: `make up`
2. Установить зависимости: `make install`
3. Проверить:

```bash
curl -X POST http://localhost:8080/api/v1/insurance/calculate \
  -H 'Content-Type: application/json' \
  -d '{"insuranceSum":30000,"dateFrom":"2025-10-01","dateTo":"2025-10-03","currency":"EUR"}'
```

Ответ:

```json
{"totalInCurrency":1.8,"totalInRub":162.45,"days":3,"dailyRate":0.6,"exchangeRate":90.2519,"insuranceSum":30000}
```

Ошибки: `{"error": "..."}`. Неверный ввод даёт 4xx (400/422), недоступный курс ЦБ даёт 502.

## Команды

| Команда        | Что делает                      |
|----------------|---------------------------------|
| `make test`    | PHPUnit (unit + functional)     |
| `make stan`    | PHPStan, level 8                |
| `make cs`      | PHP CS Fixer (Symfony + PSR-12) |

## Структура

```
src/
  Domain/          бизнес-правила, без зависимостей от Symfony
    Model/         Value Objects (Currency, InsuranceSum, TripPeriod, ...)
    Calculation/   цепочка факторов формулы (PremiumFactorInterface)
    Port/          интерфейсы: ставка за день, курс валюты
    Service/       PremiumCalculator
  Application/     use case CalculatePremium (Data in/out + handler)
  Infrastructure/  адаптеры: HTTP-контроллер, ЦБ РФ + кэш, конфиг ставок
```

## Как расширять

- Новая страховая сумма: добавить в `app.insurance.daily_rates` в `config/services.yaml`.
- Новая валюта: добавить в `app.insurance.currencies` (курс берётся из ЦБ по коду).
- Новый коэффициент в формуле: класс, реализующий `PremiumFactorInterface`. Подхватывается автоматически по тегу.
- Другой источник курсов: новая реализация `ExchangeRateProviderInterface`.

## Зависимости

- `symfony/validator`, `symfony/serializer-pack`: валидация и маппинг JSON в Data-объект (`#[MapRequestPayload]`).
- `symfony/http-client`: запрос к ЦБ РФ.
- `symfony/cache`: кэш курсов на час.
- `symfony/clock`: «сегодня» в ключе кэша, мокается в тестах.
- Dev: `phpunit`, `phpstan`, `php-cs-fixer`.
