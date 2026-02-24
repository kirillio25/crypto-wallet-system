Учет риска в этой системе означает, что перед списанием или переводом денег проверяется, нет ли подозрений на мошенничество или ошибки. Если транзакция может быть рискованной, она помечается специальным флагом и средства временно блокируются, чтобы их нельзя было потратить, пока проверка не завершена. После проверки деньги либо подтверждаются и списываются, либо возвращаются обратно.

Риск учитывается через поле risk_flag в транзакции: при создании вывода средства блокируются, статус pending. Если проверка прошла — транзакция подтверждается, флаг пустой. Если есть подозрение — транзакция отменяется, деньги возвращаются, а флаг указывает причину.


Запуск
```bash
docker compose up -d
```
Установка
```bash
docker compose run composer install
docker compose run node npm install
```

Ключ
```bash
cp src/.env.example src/.env
```

Запуск миграция и создание ключа
```bash
docker compose run artisan key:generate
docker compose run artisan migrate
```

Запуск npm
```bash
docker compose run node npm run dev
```

Тестовые данные
```bash
docker compose run artisan db:seed
```

Пользователь 1
Логин - User1@example.com
Пароль - User1@example.com

Пользовталеь 2
Логин - User2@example.com
Пароль - User2@example.com



![Скриншот](123.png)