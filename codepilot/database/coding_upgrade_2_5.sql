ALTER TABLE `coding_tasks`
    MODIFY COLUMN `task_type` enum('algorithm','sql','web') NOT NULL DEFAULT 'algorithm',
    ADD COLUMN `hints_json` text DEFAULT NULL AFTER `examples_json`;

-- ==========================================
-- 1. ПОДСКАЗКИ ДЛЯ ЗАДАЧ 1..30
-- ==========================================
UPDATE `coding_tasks` SET `hints_json` = '["Перебор вложенными циклами даёт O(n^2). Подумайте, что нужно искать для каждого числа x.","Используйте словарь (хэш-таблицу), чтобы сохранять уже пройденные числа и их индексы."]' WHERE `id` = 1;
UPDATE `coding_tasks` SET `hints_json` = '["Сначала приведите строку к нижнему регистру и оставьте только буквы и цифры.","Сравнивайте символы двумя указателями: с начала и с конца строки."]' WHERE `id` = 2;
UPDATE `coding_tasks` SET `hints_json` = '["На каждом шаге важно знать минимальную цену, которая встречалась ДО текущего дня.","Отслеживайте min_price и обновляйте max_profit = max(max_profit, price - min_price)."]' WHERE `id` = 3;
UPDATE `coding_tasks` SET `hints_json` = '["Используйте стек: открывающие скобки кладите в стек.","Когда встречаете закрывающую скобку, проверяйте вершину стека на соответствие."]' WHERE `id` = 4;
UPDATE `coding_tasks` SET `hints_json` = '["Если длины строк разные — сразу False.","Подсчитайте частоту каждой буквы в обеих строках с помощью словаря или сортировки."]' WHERE `id` = 5;
UPDATE `coding_tasks` SET `hints_json` = '["Заведите два указателя left = 0 и right = len(nums) - 1.","На каждом шаге берите середину mid = (left + right) // 2 и сужайте диапазон."]' WHERE `id` = 6;
UPDATE `coding_tasks` SET `hints_json` = '["Сумма чисел от 0 до n вычисляется по формуле n * (n + 1) / 2.","Вычтите сумму элементов массива из ожидаемой суммы."]' WHERE `id` = 7;
UPDATE `coding_tasks` SET `hints_json` = '["Соберите ненулевые элементы в новом порядке и допишите в конец нужное количество нулей."]' WHERE `id` = 8;
UPDATE `coding_tasks` SET `hints_json` = '["Алгоритм Кадане: храните текущую сумму подмассива.","Если текущая сумма стала отрицательной (или меньше текущего элемента), начинайте новый подмассив с текущего элемента."]' WHERE `id` = 9;
UPDATE `coding_tasks` SET `hints_json` = '["У всех анаграмм одинаковая строка, если отсортировать её буквы по алфавиту.","Используйте отсортированную строку как ключ в словаре для группировки, затем отсортируйте группы."]' WHERE `id` = 10;
UPDATE `coding_tasks` SET `hints_json` = '["Посчитайте частоты всех чисел в словаре.","Отсортируйте уникальные числа по убыванию частоты, возьмите первые k и отсортируйте ответ по возрастанию."]' WHERE `id` = 11;
UPDATE `coding_tasks` SET `hints_json` = '["Сделайте два прохода: сначала префиксные произведения слева направо, затем суффиксные справа налево."]' WHERE `id` = 12;
UPDATE `coding_tasks` SET `hints_json` = '["Используйте метод скользящего окна и множество (set) или словарь последних позиций символов."]' WHERE `id` = 13;
UPDATE `coding_tasks` SET `hints_json` = '["Поставьте два указателя на края массива.","На каждом шаге двигайте указатель с меньшей высотой к центру."]' WHERE `id` = 14;
UPDATE `coding_tasks` SET `hints_json` = '["Отсортируйте интервалы по начальной точке start.","Сравнивайте начало очередного интервала с концом последнего добавленного в ответ."]' WHERE `id` = 15;
UPDATE `coding_tasks` SET `hints_json` = '["В бинарном поиске хотя бы одна из половин [left..mid] или [mid..right] всегда отсортирована.","Определите, какая половина отсортирована, и проверьте, попадает ли туда target."]' WHERE `id` = 16;
UPDATE `coding_tasks` SET `hints_json` = '["Вода над столбцом i зависит от минимума из максимальной высоты слева и максимальной высоты справа.","Решается за O(n) двумя указателями с отслеживанием left_max и right_max."]' WHERE `id` = 17;
UPDATE `coding_tasks` SET `hints_json` = '["Классическое ДП: dp[i] — длина LIS, заканчивающейся в элементе i.","Для каждого i проверьте все j < i, где nums[j] < nums[i]."]' WHERE `id` = 18;
UPDATE `coding_tasks` SET `hints_json` = '["Создайте таблицу dp размером (m+1) x (n+1), где dp[i][j] — расстояние для префиксов.","Если символы равны: dp[i][j] = dp[i-1][j-1], иначе 1 + min(вставка, удаление, замена)."]' WHERE `id` = 19;
UPDATE `coding_tasks` SET `hints_json` = '["Для базового прохождения можно слить два отсортированных массива двумя указателями за O(n+m).","Для оптимального O(log(min(n,m))) используйте бинарный поиск по точке разбиения меньшего массива."]' WHERE `id` = 20;

UPDATE `coding_tasks` SET `hints_json` = '["Используйте WHERE с двумя условиями через AND."]' WHERE `id` = 21;
UPDATE `coding_tasks` SET `hints_json` = '["В ORDER BY можно указать несколько столбцов: сначала price DESC, затем id ASC."]' WHERE `id` = 22;
UPDATE `coding_tasks` SET `hints_json` = '["Сгруппируйте строки через GROUP BY user_id."]' WHERE `id` = 23;
UPDATE `coding_tasks` SET `hints_json` = '["Сделайте LEFT JOIN orders ON users.id = orders.user_id и отфильтруйте WHERE orders.id IS NULL."]' WHERE `id` = 24;
UPDATE `coding_tasks` SET `hints_json` = '["Объедините order_items и products по product_id, затем используйте SUM(p.price * oi.qty)."]' WHERE `id` = 25;
UPDATE `coding_tasks` SET `hints_json` = '["Найдите максимальную зарплату среди тех, что строго меньше общего MAX(salary)."]' WHERE `id` = 26;
UPDATE `coding_tasks` SET `hints_json` = '["Группировка по email + условие HAVING COUNT(*) > 1."]' WHERE `id` = 27;
UPDATE `coding_tasks` SET `hints_json` = '["Сравните e.salary с подзапросом: (SELECT AVG(salary) FROM employees WHERE department = e.department)."]' WHERE `id` = 28;
UPDATE `coding_tasks` SET `hints_json` = '["Используйте CTE (WITH) и оконную функцию ROW_NUMBER() OVER (PARTITION BY department ORDER BY salary DESC)."]' WHERE `id` = 29;
UPDATE `coding_tasks` SET `hints_json` = '["Оконная функция SUM(amount) OVER (ORDER BY sale_date, id) считает накопительный итог без GROUP BY."]' WHERE `id` = 30;

-- Убираем готовое решение из стартовых шаблонов SQL 29 и 30
UPDATE `coding_task_templates`
SET `starter_code` = '-- Найдите сотрудника с максимальной зарплатой в каждом отделе\nSELECT '
WHERE `task_id` = 29 AND `language_code` = 'sql';

UPDATE `coding_task_templates`
SET `starter_code` = '-- Посчитайте накопительный итог продаж (running_total)\nSELECT '
WHERE `task_id` = 30 AND `language_code` = 'sql';

-- ==========================================
-- 2. НОВЫЕ HTML / CSS (WEB) ЗАДАЧИ (31..40)
-- ==========================================
DELETE FROM `coding_tasks` WHERE `id` >= 31;

INSERT INTO `coding_tasks` (`id`, `title`, `slug`, `task_type`, `difficulty`, `category`, `description`, `examples_json`, `hints_json`, `constraints_text`) VALUES
(31, 'Семантическая карточка новости', 'web-semantic-article', 'web', 'Easy', 'HTML: Семантика',
'Сверстайте семантическую карточку новости.\n\nТребования:\n1. Оберните карточку в тег `article` с классом `news-card`.\n2. Внутри должен быть заголовок `h2`, текст описания `p`, тег даты `time` с заполненным атрибутом `datetime` и ссылка `a` с атрибутом `href`.',
NULL,
'["Не заменяйте article обычным div — проверка ищет именно тег article.news-card.","У тега <time> обязательно укажите datetime, например datetime=\"2026-05-20\"."]',
'Проверяется семантическая структура DOM'),

(32, 'Доступная форма входа', 'web-accessible-form', 'web', 'Easy', 'HTML: Формы',
'Создайте форму с корректной связью подписи и поля ввода.\n\nТребования:\n1. Используйте тег `form`.\n2. Добавьте `label` и поле `input` типа `email` с атрибутом `required`.\n3. Значение `for` у `label` должно совпадать с `id` у `input`.\n4. Добавьте кнопку `button` с `type="submit"`.',
NULL,
'["Связь делается через одинаковые значения for=\"...\" на label и id=\"...\" на input.","Не забудьте type=\"email\" и required на поле ввода."]',
'Проверяются атрибуты доступности и валидации'),

(33, 'Горизонтальная навигация на Flexbox', 'web-flex-navbar', 'web', 'Easy', 'CSS: Flexbox',
'Превратите вертикальный список ссылок в горизонтальную шапку.\n\nТребования:\n1. Контейнер `nav.navbar` должен использовать `display: flex` (или `inline-flex`).\n2. Внутри `nav.navbar` должно быть минимум 3 ссылки `a`.\n3. Ссылки должны располагаться в одну горизонтальную линию с отступами между ними.',
NULL,
'["Задайте для .navbar свойства display: flex; align-items: center; gap: 16px;.","Убедитесь, что внутри nav действительно 3 тега <a>."]',
'Проверяется Flexbox и реальная геометрия ссылок'),

(34, 'Идеальное центрирование блока', 'web-center-box', 'web', 'Easy', 'CSS: Центрирование',
'Отцентрируйте синий квадрат `.box` ровно по центру контейнера `.stage` (и по горизонтали, и по вертикали).\n\nМожно использовать Flexbox, CSS Grid или абсолютное позиционирование — проверяется фактическое положение блока.',
NULL,
'["Самый короткий способ через Flexbox: display: flex; justify-content: center; align-items: center; на .stage.","Через Grid достаточно display: grid; place-items: center;."]',
'Допуск отклонения от центра <= 3px'),

(35, 'Аватар со статусом онлайн', 'web-avatar-badge', 'web', 'Medium', 'CSS: Позиционирование',
'Разместите зелёную точку `.status-dot` в правом нижнем углу блока `.avatar-wrap`.\n\nТребования:\n1. `.avatar-wrap` должен иметь `position: relative`.\n2. `.status-dot` должен иметь `position: absolute`, круглую форму (`border-radius`) и находиться внутри границ `.avatar-wrap` в его правой нижней четверти.',
NULL,
'["Задайте .avatar-wrap { position: relative; } и .status-dot { position: absolute; right: 4px; bottom: 4px; }.","Для круглой формы задайте одинаковые width/height и border-radius: 50%."]',
'Проверяется relative + absolute и координаты'),

(36, 'Адаптивная сетка карточек на Grid', 'web-css-grid', 'web', 'Medium', 'CSS: Grid',
'Сделайте сетку из 3 карточек в один ряд с помощью CSS Grid.\n\nТребования:\n1. Контейнер `.products-grid` должен использовать `display: grid` и `gap` (не менее 12px).\n2. Внутри `.products-grid` должно быть минимум 3 элемента `.product-card`.\n3. Все 3 карточки должны отображаться в одном ряду (на одной горизонтали).',
NULL,
'["Используйте grid-template-columns: repeat(3, 1fr); и gap: 16px; на .products-grid."] ',
'Проверяется display: grid, gap и 3 колонки'),

(37, 'Стилизованная кнопка с переходом', 'web-styled-button', 'web', 'Medium', 'CSS: Блочная модель',
'Оформите кнопку `.cta-btn` по стандартам современного UI.\n\nТребования:\n1. `box-sizing: border-box` и `cursor: pointer`.\n2. Скругление углов (`border-radius` не менее `8px`).\n3. Внутренние отступы (`padding-top/bottom` >= 10px, `padding-left/right` >= 20px).\n4. Настроен плавный `transition` (длительность > 0s).',
NULL,
'["Добавьте transition: all 0.2s ease; (или background-color 0.2s).","Не забудьте явно указать box-sizing: border-box и cursor: pointer."]',
'Проверяются вычисленные стили getComputedStyle'),

(38, 'Двухколоночный макет страницы', 'web-two-column-layout', 'web', 'Medium', 'CSS: Макет',
'Сверстайте классический макет: боковая панель слева и основная область справа.\n\nТребования:\n1. Контейнер `.layout` располагает `.sidebar` и `.content` рядом по горизонтали.\n2. Ширина `.sidebar` должна быть от `180px` до `280px`.\n3. `.content` должен находиться правее `.sidebar` и быть шире его.',
NULL,
'["На .layout задайте display: flex; gap: 20px;. На .sidebar — flex: 0 0 220px;, а на .content — flex: 1;."]',
'Проверяется взаимное расположение и ширина блоков'),

(39, 'Липкая шапка (Sticky Header)', 'web-sticky-header', 'web', 'Hard', 'CSS: Позиционирование',
'Сделайте шапку `.sticky-nav` прилипающей к верхнему краю при прокрутке.\n\nТребования:\n1. `position: sticky` и `top: 0px`.\n2. `z-index` не ниже `10`.\n3. Ширина `.sticky-nav` должна совпадать с шириной родителя `.page-wrap`.',
NULL,
'["Задайте .sticky-nav { position: sticky; top: 0; z-index: 10; width: 100%; }."]',
'Проверяется position, top, z-index и ширина'),

(40, 'Медиа-блоки с пропорциями 16:9', 'web-aspect-ratio', 'web', 'Hard', 'CSS: Современный CSS',
'Создайте галерею из 2 медиа-блоков, которые строго держат соотношение сторон 16:9.\n\nТребования:\n1. Внутри `.media-grid` (в один ряд) находятся 2 блока `.media-box`.\n2. У каждого `.media-box` задано `overflow: hidden` и скругление `border-radius` >= 8px.\n3. Реальное соотношение `width / height` каждого `.media-box` должно быть 16:9 (около `1.78`).',
NULL,
'["Используйте современное CSS-свойство aspect-ratio: 16 / 9; на .media-box.","Чтобы блоки встали рядом, задайте .media-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }."]',
'Допуск соотношения сторон 16:9 (±0.08)');

INSERT INTO `coding_task_templates` (`task_id`, `language_code`, `function_name`, `starter_code`) VALUES
(31, 'web', NULL, '{"html":"<article class=\"news-card\">\n  <!-- Добавьте h2, p, time[datetime] и a[href] -->\n</article>","css":".news-card {\n  padding: 20px;\n  border: 1px solid #d6e4ff;\n  border-radius: 14px;\n  font-family: sans-serif;\n}\n"}'),
(32, 'web', NULL, '{"html":"<form class=\"login-form\">\n  <!-- Добавьте связанные label и input[type=email][required], а также button[type=submit] -->\n</form>","css":".login-form {\n  display: flex;\n  flex-direction: column;\n  gap: 10px;\n  max-width: 300px;\n  font-family: sans-serif;\n}\n"}'),
(33, 'web', NULL, '{"html":"<nav class=\"navbar\">\n  <a href=\"#\">Главная</a>\n  <a href=\"#\">Задачи</a>\n  <a href=\"#\">Профиль</a>\n</nav>","css":".navbar {\n  padding: 12px 16px;\n  background: #f4f7ff;\n  border-radius: 12px;\n}\n.navbar a {\n  text-decoration: none;\n  color: #1c1f25;\n  font-family: sans-serif;\n}\n"}'),
(34, 'web', NULL, '{"html":"<div class=\"stage\">\n  <div class=\"box\"></div>\n</div>","css":".stage {\n  width: 100%;\n  height: 240px;\n  border: 2px dashed #94a3b8;\n  border-radius: 14px;\n}\n.box {\n  width: 80px;\n  height: 80px;\n  background: #387FF5;\n  border-radius: 12px;\n}\n"}'),
(35, 'web', NULL, '{"html":"<div class=\"avatar-wrap\">\n  <div class=\"avatar\">CP</div>\n  <span class=\"status-dot\"></span>\n</div>","css":".avatar-wrap {\n  width: 96px;\n  height: 96px;\n  margin: 20px;\n}\n.avatar {\n  width: 100%;\n  height: 100%;\n  border-radius: 50%;\n  background: #387FF5;\n  color: #fff;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  font-family: sans-serif;\n  font-weight: bold;\n}\n.status-dot {\n  width: 18px;\n  height: 18px;\n  background: #22c55e;\n  border: 3px solid #fff;\n}\n"}'),
(36, 'web', NULL, '{"html":"<div class=\"products-grid\">\n  <div class=\"product-card\">Товар 1</div>\n  <div class=\"product-card\">Товар 2</div>\n  <div class=\"product-card\">Товар 3</div>\n</div>","css":".products-grid {\n  padding: 12px;\n}\n.product-card {\n  padding: 20px;\n  background: #eef4ff;\n  border-radius: 12px;\n  font-family: sans-serif;\n  text-align: center;\n}\n"}'),
(37, 'web', NULL, '{"html":"<button class=\"cta-btn\">Отправить решение</button>","css":".cta-btn {\n  background: #387FF5;\n  color: #ffffff;\n  border: none;\n  font-size: 15px;\n  font-weight: 600;\n}\n"}'),
(38, 'web', NULL, '{"html":"<div class=\"layout\">\n  <aside class=\"sidebar\">Меню</aside>\n  <main class=\"content\">Основной контент</main>\n</div>","css":".layout {\n  min-height: 180px;\n  font-family: sans-serif;\n}\n.sidebar {\n  background: #eef4ff;\n  padding: 16px;\n  border-radius: 12px;\n}\n.content {\n  background: #f8fafc;\n  border: 1px solid #e2e8f0;\n  padding: 16px;\n  border-radius: 12px;\n}\n"}'),
(39, 'web', NULL, '{"html":"<div class=\"page-wrap\">\n  <header class=\"sticky-nav\">Навигация</header>\n  <div style=\"height: 600px; padding: 16px;\">Контент страницы...</div>\n</div>","css":".page-wrap {\n  width: 100%;\n  font-family: sans-serif;\n}\n.sticky-nav {\n  background: #387FF5;\n  color: #fff;\n  padding: 14px 20px;\n  box-sizing: border-box;\n}\n"}'),
(40, 'web', NULL, '{"html":"<div class=\"media-grid\">\n  <div class=\"media-box\">Превью 1</div>\n  <div class=\"media-box\">Превью 2</div>\n</div>","css":".media-grid {\n  padding: 10px;\n}\n.media-box {\n  background: #1e293b;\n  color: #fff;\n  display: flex;\n  align-items: center;\n  justify-content: center;\n  font-family: sans-serif;\n}\n"}');

INSERT INTO `coding_test_cases` (`task_id`, `input_json`, `expected_output_json`, `is_sample`, `test_order`) VALUES
(31, '{"type":"exists","selector":"article.news-card","desc":"Корневой тег article.news-card присутствует"}', '"Наличие article.news-card"', 1, 1),
(31, '{"type":"exists","selector":"article.news-card h2","desc":"Внутри карточки есть заголовок h2"}', '"Наличие h2"', 1, 2),
(31, '{"type":"exists","selector":"article.news-card p","desc":"Внутри карточки есть параграф p"}', '"Наличие p"', 1, 3),
(31, '{"type":"has_attr","selector":"article.news-card time","attr":"datetime","desc":"Тег time имеет атрибут datetime"}', '"time[datetime]"', 1, 4),
(31, '{"type":"has_attr","selector":"article.news-card a","attr":"href","desc":"Ссылка a имеет атрибут href"}', '"a[href]"', 1, 5),

(32, '{"type":"exists","selector":"form","desc":"Тег form присутствует"}', '"Наличие form"', 1, 1),
(32, '{"type":"has_attr","selector":"form input[type=\\"email\\"]","attr":"required","desc":"Поле input[type=email] имеет атрибут required"}', '"input[type=email][required]"', 1, 2),
(32, '{"type":"attr_match","selector1":"form label","attr1":"for","selector2":"form input[type=\\"email\\"]","attr2":"id","desc":"Атрибут for у label совпадает с id у input"}', '"label[for] === input[id]"', 1, 3),
(32, '{"type":"exists","selector":"form button[type=\\"submit\\"]","desc":"Кнопка отправки button[type=submit] присутствует"}', '"button[type=submit]"', 1, 4),

(33, '{"type":"style","selector":"nav.navbar","prop":"display","values":["flex","inline-flex"],"desc":"nav.navbar использует display: flex"}', '"display: flex"', 1, 1),
(33, '{"type":"min_count","selector":"nav.navbar a","min":3,"desc":"Внутри nav.navbar минимум 3 ссылки"}', '">= 3 ссылок"', 1, 2),
(33, '{"type":"row_layout","selector":"nav.navbar a","min_count":3,"desc":"Ссылки выстроены в один горизонтальный ряд с отступами"}', '"Горизонтальный ряд"', 1, 3),

(34, '{"type":"exists","selector":".stage .box","desc":"Блок .box находится внутри .stage"}', '".stage > .box"', 1, 1),
(34, '{"type":"centered_in","container":".stage","child":".box","tolerance":3,"desc":"Блок .box отцентрирован по X и Y внутри .stage"}', '"Центр (±3px)"', 1, 2),

(35, '{"type":"style","selector":".avatar-wrap","prop":"position","values":["relative"],"desc":".avatar-wrap имеет position: relative"}', '"position: relative"', 1, 1),
(35, '{"type":"style","selector":".status-dot","prop":"position","values":["absolute"],"desc":".status-dot имеет position: absolute"}', '"position: absolute"', 1, 2),
(35, '{"type":"style_gt","selector":".status-dot","prop":"border-radius","min":8,"desc":".status-dot имеет скруглённую форму"}', '"border-radius >= 8px"', 1, 3),
(35, '{"type":"corner_bottom_right","container":".avatar-wrap","child":".status-dot","desc":".status-dot расположен в правом нижнем углу .avatar-wrap"}', '"Правый нижний угол"', 1, 4),

(36, '{"type":"style","selector":".products-grid","prop":"display","values":["grid","inline-grid"],"desc":".products-grid использует display: grid"}', '"display: grid"', 1, 1),
(36, '{"type":"style_gt","selector":".products-grid","prop":"column-gap","min":12,"desc":"Задан отступ между колонками (gap >= 12px)"}', '"gap >= 12px"', 1, 2),
(36, '{"type":"row_layout","selector":".products-grid .product-card","min_count":3,"desc":"Все 3 карточки отображаются в одном ряду"}', '"3 карточки в ряд"', 1, 3),

(37, '{"type":"style","selector":".cta-btn","prop":"box-sizing","values":["border-box"],"desc":"Задано box-sizing: border-box"}', '"box-sizing: border-box"', 1, 1),
(37, '{"type":"style","selector":".cta-btn","prop":"cursor","values":["pointer"],"desc":"Задано cursor: pointer"}', '"cursor: pointer"', 1, 2),
(37, '{"type":"style_gt","selector":".cta-btn","prop":"border-radius","min":8,"desc":"Скругление углов border-radius >= 8px"}', '"border-radius >= 8px"', 1, 3),
(37, '{"type":"style_gt","selector":".cta-btn","prop":"padding-top","min":10,"desc":"Вертикальный padding >= 10px"}', '"padding-top >= 10px"', 1, 4),
(37, '{"type":"style_gt","selector":".cta-btn","prop":"padding-left","min":20,"desc":"Горизонтальный padding >= 20px"}', '"padding-left >= 20px"', 1, 5),
(37, '{"type":"transition_nonzero","selector":".cta-btn","desc":"Задан плавный CSS transition"}', '"transition > 0s"', 1, 6),

(38, '{"type":"rect_range","selector":".layout .sidebar","dim":"width","min":180,"max":280,"desc":"Ширина .sidebar в диапазоне 180px–280px"}', '"180..280px"', 1, 1),
(38, '{"type":"two_columns","left":".layout .sidebar","right":".layout .content","desc":".content расположен справа от .sidebar и шире его"}', '"Слева sidebar, справа content"', 1, 2),

(39, '{"type":"style","selector":".sticky-nav","prop":"position","values":["sticky","-webkit-sticky"],"desc":".sticky-nav имеет position: sticky"}', '"position: sticky"', 1, 1),
(39, '{"type":"style","selector":".sticky-nav","prop":"top","values":["0px"],"desc":".sticky-nav имеет top: 0"}', '"top: 0px"', 1, 2),
(39, '{"type":"zindex_min","selector":".sticky-nav","min":10,"desc":"z-index не меньше 10"}', '"z-index >= 10"', 1, 3),
(39, '{"type":"full_width_match","parent":".page-wrap","child":".sticky-nav","desc":"Ширина .sticky-nav равна ширине .page-wrap"}', '"100% ширины"', 1, 4),

(40, '{"type":"row_layout","selector":".media-grid .media-box","min_count":2,"desc":"Два блока .media-box расположены рядом в одном ряду"}', '"2 блока в ряд"', 1, 1),
(40, '{"type":"style","selector":".media-box","prop":"overflow","values":["hidden"],"desc":"Задано overflow: hidden"}', '"overflow: hidden"', 1, 2),
(40, '{"type":"style_gt","selector":".media-box","prop":"border-radius","min":8,"desc":"Скругление углов border-radius >= 8px"}', '"border-radius >= 8px"', 1, 3),
(40, '{"type":"aspect_ratio","selector":".media-box","target":1.7778,"tolerance":0.08,"desc":"Пропорции .media-box соответствуют 16:9"}', '"16:9 (~1.78)"', 1, 4);