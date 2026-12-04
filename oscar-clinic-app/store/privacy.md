# Анкеты о данных

## App Store — App Privacy («Nutrition label»)
Сбор данных: **да**. Трекинг (передача рекламным сетям): **нет**. Всё ниже — «Linked to the user», цель — **App Functionality**:
| Категория Apple | Что именно |
|---|---|
| Contact Info → Name, Phone Number | имя и телефон для входа по SMS |
| Health & Fitness → Health | медкарта, анкета здоровья, дневник капель, тест Амслера, самочувствие |
| User Content → Other User Content, Customer Support | переписка с врачом и регистратурой, отзывы |
| Identifiers → User ID | номер пациента |
Не собираются: местоположение, контакты телефона, фото, финансы, история браузера, реклама.

## Google Play — Data safety
- Собираются: Personal info (Name, Phone number), Health and fitness (Health info), Messages (Other in‑app messages).
- Передача третьим лицам: **нет** (amoCRM, SMS‑провайдер и Google Gemini — обработчики клиники, «service providers» — по правилам Google это не «sharing»).
- Шифрование при передаче: **да** (HTTPS).
- Удаление: **да** — в приложении: Профиль → «Удалить аккаунт». Для формы Google нужна и веб‑ссылка: https://oscarclinic.kz/kabinet/#/profile
- Health apps declaration (Policy → App content → Health apps): выбрать «Medical — patient portal / appointment management».

## Доступ для проверяющих (App Review / Play review)
Перед отправкой включите в настройках плагина «демо‑код» только для отдельного тестового номера или создайте тестового пациента, и укажите в поле «Sign‑in information / App access»:
> Телефон: +7 7XX XXX XX XX, код из SMS: показывается на экране (демо‑режим для проверки).
После одобрения демо‑код отключите.
