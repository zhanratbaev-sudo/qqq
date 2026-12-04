# OSCAR CLINIC — приложение для App Store и Google Play

Нативная оболочка (Capacitor 9) вокруг личного кабинета `https://oscarclinic.kz/kabinet/` из плагина **oscar-clinic-cabinet ≥ 1.3**. Все экраны, данные и обновления приходят с сайта — новая версия кабинета на сайте сразу появляется в приложении без публикации в магазинах.

## Что есть только в приложении
- **Напоминания на телефоне** (локальные уведомления): капли по расписанию врача, приём накануне в 19:00 и за 2 часа, тест Амслера раз в месяц. Расписание на 7 дней вперёд пересобирается при каждом открытии.
- **Тактильный отклик** при отметке капель и в тесте.
- **Системное «Поделиться»** для «приведи друга».
- **Ссылки из SMS** `oscarclinic.kz/kabinet/...` открываются сразу в приложении (Universal Links / App Links).
- **Вход помнится 180 дней.**
- **Удаление аккаунта** в профиле — обязательное требование Apple и Google.
- Страница «Нет интернета» вместо ошибки, иконка и заставка в фирменном золоте.

На сайте кабинет показывает кнопку «Скачать приложение», когда в настройках плагина указаны ссылки на магазины.

## Структура
```
capacitor.config.json   appId kz.oscarclinic.app, адрес кабинета, метка OscarClinicApp в User-Agent
www/                    офлайн‑страница
resources/              исходники иконки и заставки (npm run assets пересоздаёт все размеры)
android/  ios/          нативные проекты
store/                  иконки, баннер Google Play, скриншоты, тексты и анкеты о данных
../.github/workflows/   сборка в GitHub Actions: app-android.yml, app-ios.yml
```

## Публикация — по шагам

### 0. Кто публикует
Apple (правило 5.1.1 (ix)) требует, чтобы медицинские приложения публиковало **юрлицо клиники**, а не частный разработчик. Аккаунты регистрируйте на ТОО клиники: понадобятся **D‑U‑N‑S номер** (бесплатно, 1–2 недели) и сайт.
- Apple Developer Program — $99 в год: developer.apple.com/programs/enroll
- Google Play Console — $25 один раз: play.google.com/console. Для организации нужна проверка документов.

### 1. Google Play
1. Создайте ключ загрузки (один раз, храните надёжно):
   `keytool -genkey -v -keystore upload.jks -alias oscar -keyalg RSA -keysize 2048 -validity 10000`
2. В GitHub → Settings → Secrets → Actions добавьте: `ANDROID_KEYSTORE_BASE64` (`base64 -w0 upload.jks`), `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS` (`oscar`), `ANDROID_KEY_PASSWORD`.
3. Actions → **App · Android** → Run workflow → скачайте `.aab` из артефактов.
4. Play Console → создать приложение → «Внутреннее тестирование» → загрузить `.aab`. Play App Signing включится автоматически.
5. Play Console → Setup → App signing: скопируйте **SHA‑256 ключа подписи приложения** → в WordPress «Oscar Clinic → Личный кабинет → Мобильное приложение» → поле SHA‑256. Это включает открытие ссылок из SMS в приложении.
6. Заполните карточку (тексты — `store/listing.md`, графика — `store/`), Data safety и Health apps (`store/privacy.md`), отправьте на проверку.
7. (Необязательно) секрет `PLAY_SERVICE_ACCOUNT_JSON` — тогда сборка сама загружается во внутреннее тестирование.

### 2. App Store
1. App Store Connect → Apps → «+» → New App: Bundle ID `kz.oscarclinic.app`, имя «OSCAR CLINIC».
2. В developer.apple.com → Identifiers → `kz.oscarclinic.app` включите **Associated Domains**.
3. App Store Connect → Users and Access → Integrations → **App Store Connect API** → ключ с ролью Admin. Секреты GitHub: `APPLE_TEAM_ID`, `ASC_KEY_ID`, `ASC_ISSUER_ID`, `ASC_KEY_P8` (содержимое .p8).
4. Actions → **App · iOS** → Run workflow. Сборка подпишется автоматически и появится в TestFlight через 10–30 минут.
5. В WordPress (настройки «Мобильное приложение») впишите **Team ID** — для Universal Links.
6. Карточка: скриншоты `store/screenshots/ios` (6,7″ 1290×2796), тексты, App Privacy (`store/privacy.md`), доступ для проверяющего — демо‑вход. Отправьте на проверку.

### 3. После одобрения
Впишите ссылки на App Store и Google Play в настройках плагина — в кабинете на сайте появится «Скачать приложение».

## Почему Apple не отклонит «сайт в обёртке» (правило 4.2)
У приложения есть то, чего нет у сайта: локальные напоминания о каплях и приёмах, тактильный отклик, системное «Поделиться», открытие ссылок из SMS, офлайн‑экран, удаление аккаунта. Укажите это в «Notes for review».

## Локальная разработка
Нужны Node 24, для Android — Android Studio (JDK 21), для iOS — macOS с Xcode 26.
```
npm install
npx cap sync
npx cap open android   # или ios
```
Чтобы проверить на тестовом сайте, временно поменяйте `server.url` в `capacitor.config.json`.
