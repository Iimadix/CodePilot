-- Python (route=1, lang=1)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие типы данных в Python являются неизменяемыми (immutable)?', 'В Python неизменяемыми являются числа (int, float), строки (str), кортежи (tuple), bool, bytes и frozenset. Списки (list), словари (dict) и множества (set) — изменяемые.', 1, 1, 1, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'str (строка)', 1),
(@qid, 'tuple (кортеж)', 1),
(@qid, 'int (целое число)', 1),
(@qid, 'list (список)', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие встроенные коллекции в Python обеспечивают поиск за O(1) в среднем?', 'Благодаря хэш-таблицам поиск ключа в dict и элемента в set выполняется в среднем за O(1), в отличие от list и tuple (O(n)).', 1, 1, 2, 2, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'set (множество)', 1),
(@qid, 'dict (словарь, по ключу)', 1),
(@qid, 'list (список)', 0),
(@qid, 'tuple (кортеж)', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения о GIL и многопоточности в CPython верны?', 'При операциях ввода-вывода (сеть, диск) поток отпускает GIL. Для CPU-bound вычислений используют multiprocessing, создающий отдельные процессы со своим GIL.', 1, 1, 6, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Потоки освобождают GIL во время I/O-операций', 1),
(@qid, 'multiprocessing позволяет обойти GIL для CPU-задач', 1),
(@qid, 'Модуль threading распараллеливает вычисления по всем ядрам CPU', 0),
(@qid, 'GIL полностью запрещает работу asyncio', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие механизмы использует сборщик мусора (GC) в CPython?', 'Основной механизм — подсчёт ссылок (reference counting), дополнительный — поколенческий сборщик (generations 0, 1, 2) для удаления циклических ссылок.', 1, 1, 8, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Подсчёт ссылок (Reference Counting)', 1),
(@qid, 'Поколенческий поиск циклических ссылок', 1),
(@qid, 'Обязательное ручное удаление через free()', 0),
(@qid, 'Сборка мусора запускается только при завершении программы', 0);

-- C++ (route=1, lang=2)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения верны для указателей и ссылок в C++?', 'Указатель может быть nullptr и менять адрес, а ссылка обязана быть инициализирована при создании и не может переназначаться.', 1, 2, 10, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Указатель может принимать значение nullptr', 1),
(@qid, 'Ссылку нельзя переназначить на другой объект после инициализации', 1),
(@qid, 'Ссылка может быть равна NULL', 0),
(@qid, 'Указатели запрещены в современном C++', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Что верно для struct и class в языке C++?', 'Единственное формальное отличие — модификатор доступа и наследования по умолчанию (public в struct, private в class). Оба поддерживают методы и конструкторы.', 1, 2, 12, 2, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Оба могут содержать методы, конструкторы и деструкторы', 1),
(@qid, 'В struct доступ по умолчанию public, а в class — private', 1),
(@qid, 'struct не поддерживает наследование', 0),
(@qid, 'class всегда размещается только в куче', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие классы стандартной библиотеки C++ являются умными указателями?', 'В заголовке <memory> находятся std::unique_ptr, std::shared_ptr и std::weak_ptr.', 1, 2, 11, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'std::unique_ptr', 1),
(@qid, 'std::shared_ptr', 1),
(@qid, 'std::weak_ptr', 1),
(@qid, 'void*', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие возможности добавлены в стандартах C++17 и C++20?', 'C++17 принёс std::string_view, std::variant и Structured Bindings, а C++20 — концепты (Concepts), диапазоны (Ranges) и корутины.', 1, 2, 17, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'std::string_view и Structured Bindings (C++17)', 1),
(@qid, 'Концепты (Concepts) и корутины (C++20)', 1),
(@qid, 'Встроенный автоматический Garbage Collector', 0),
(@qid, 'Полное удаление ручной работы с памятью', 0);

-- C# (route=1, lang=3)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Выберите все базовые принципы ООП, реализованные в C#:', '4 фундаментальных принципа ООП: инкапсуляция, наследование, полиморфизм и абстракция.', 1, 3, 20, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Инкапсуляция и Наследование', 1),
(@qid, 'Полиморфизм и Абстракция', 1),
(@qid, 'Множественное наследование от нескольких классов', 0),
(@qid, 'Запрет на использование интерфейсов', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие типы в C# относятся к типам значений (Value Types)?', 'Примитивные числовые типы (int, double, bool), структуры (struct) и перечисления (enum) — это Value Types. string и object — Reference Types.', 1, 3, 21, 2, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'int и double', 1),
(@qid, 'struct и enum', 1),
(@qid, 'string', 0),
(@qid, 'object', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения верны для времени жизни сервисов в DI-контейнере ASP.NET Core?', 'Transient — новый объект при каждом обращении; Scoped — один на HTTP-запрос; Singleton — один на всё время жизни приложения.', 1, 3, 24, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Transient создаётся заново при каждом запросе зависимости', 1),
(@qid, 'Scoped живёт в рамках одного HTTP-запроса', 1),
(@qid, 'Singleton создаётся в единственном экземпляре на всё приложение', 1),
(@qid, 'Scoped хранится в LocalStorage браузера', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие практики правильны при работе с async/await в C#?', 'Следует возвращать Task/Task<T> (избегая async void) и не блокировать выполнение через .Result или .Wait().', 1, 3, 25, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Возвращать Task или Task<T> вместо async void', 1),
(@qid, 'Избегать блокирующих вызовов .Result и .Wait()', 1),
(@qid, 'Всегда запускать await внутри lock()', 0),
(@qid, 'Помечать все методы API как async void', 0);

-- JavaScript (route=2, lang=4)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие типы данных в JavaScript относятся к примитивным?', 'В JS 7 примитивов: string, number, boolean, null, undefined, symbol и bigint. Массивы и функции — это объекты.', 2, 4, 30, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'string и number', 1),
(@qid, 'boolean, null и undefined', 1),
(@qid, 'symbol и bigint', 1),
(@qid, 'Array и Object', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какими особенностями обладают стрелочные функции (=>) в JavaScript?', 'Стрелочные функции берут this и arguments из внешнего лексического окружения и не могут использоваться как конструкторы с new.', 2, 4, 31, 2, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Не имеют собственного контекста this', 1),
(@qid, 'Не имеют собственного объекта arguments', 1),
(@qid, 'Не могут вызываться с оператором new', 1),
(@qid, 'Всегда выполняются в отдельном потоке Web Worker', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие задачи попадают в очередь микрозадач (Microtask Queue) в Event Loop?', 'Микрозадачами являются обработчики Promise (.then/.catch/.finally), queueMicrotask() и MutationObserver. Таймеры и события DOM — это макрозадачи.', 2, 4, 33, 3, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Колбэки Promise.then / catch / finally', 1),
(@qid, 'Задачи, добавленные через queueMicrotask()', 1),
(@qid, 'Колбэки setTimeout(..., 0)', 0),
(@qid, 'Обработчики клика мыши', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие коллекции в JS держат слабые ссылки на объекты-ключи, не мешая сборщику мусора?', 'WeakMap и WeakSet хранят слабые ссылки на объекты, что помогает избегать утечек памяти.', 2, 4, 32, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'WeakMap', 1),
(@qid, 'WeakSet', 1),
(@qid, 'Обычный Map', 0),
(@qid, 'Обычный Array', 0);

-- HTML (route=2, lang=5)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие из перечисленных HTML-тегов по умолчанию являются блочными (block)?', 'div, p, section, h1–h6 по умолчанию имеют display: block, тогда как span и a — строчные (inline).', 2, 5, 40, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, '<div> и <p>', 1),
(@qid, '<section> и <h1>', 1),
(@qid, '<span>', 0),
(@qid, '<a>', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие теги относятся к семантической разметке HTML5?', 'Семантические теги описывают смысл блока: header, main, footer, article, section, nav. Теги div и span смысла не несут.', 2, 5, 43, 2, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, '<header>, <main>, <footer>', 1),
(@qid, '<article>, <section>, <nav>', 1),
(@qid, '<div>', 0),
(@qid, '<span>', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения верны для атрибутов форм readonly и disabled?', 'Оба запрещают редактирование пользователем, но readonly отправляет значение при submit, а disabled исключает поле из отправки.', 2, 5, 42, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Поле с readonly отправляет данные на сервер при отправке формы', 1),
(@qid, 'Поле с disabled не отправляется на сервер', 1),
(@qid, 'Оба атрибута запрещают пользователю менять текст в поле', 1),
(@qid, 'disabled полностью скрывает элемент со страницы', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие практики повышают безопасность и скорость загрузки ресурсов в HTML?', 'Для скриптов используют async/defer, для внешних ссылок с _blank — rel="noopener", а критичные ресурсы предзагружают через preload.', 2, 5, 44, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Использовать async или defer для <script>', 1),
(@qid, 'Добавлять rel="noopener" для ссылок с target="_blank"', 1),
(@qid, 'Использовать <link rel="preload"> для критичных шрифтов', 1),
(@qid, 'Подключать все тяжелые JS-скрипты синхронно в <head>', 0);

-- CSS (route=2, lang=6)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Что происходит при установке box-sizing: border-box; в CSS?', 'Внутренние отступы (padding) и рамка (border) начинают включаться в указанные width и height блока, а внешний margin по-прежнему остаётся снаружи.', 2, 6, 51, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'padding включается внутрь заданных width и height', 1),
(@qid, 'border включается внутрь заданных width и height', 1),
(@qid, 'margin включается внутрь width', 0),
(@qid, 'Элемент автоматически становится position: fixed', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие единицы измерения в CSS являются относительными?', 'rem, em, vw, vh и % рассчитываются относительно шрифта или окна браузера, а px и cm — абсолютные единицы.', 2, 6, 53, 2, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'rem и em', 1),
(@qid, 'vw и vh', 1),
(@qid, 'px (пиксели)', 0),
(@qid, 'cm (сантиметры)', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения о Flexbox и CSS Grid верны?', 'Flexbox создан для одномерного потока (ось X или Y), а CSS Grid — для полноценной двумерной сетки из строк и колонок.', 2, 6, 52, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Flexbox удобнее для одномерных компонентов (меню, ряд кнопок)', 1),
(@qid, 'CSS Grid предназначен для двумерных сеток (строки + колонки)', 1),
(@qid, 'Grid запрещено совмещать с Flexbox на одной странице', 0),
(@qid, 'Flexbox не поддерживает перенос строк (flex-wrap)', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие CSS-свойства оптимальнее всего анимировать с точки зрения производительности (без Reflow)?', 'Анимация transform и opacity выполняется композитором на GPU без пересчёта геометрии макета (Reflow).', 2, 6, 55, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'transform', 1),
(@qid, 'opacity', 1),
(@qid, 'width и height', 0),
(@qid, 'top и left', 0);

-- SQL (route=3, lang=7)
INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие команды SQL относятся к DML (Data Manipulation Language)?', 'DML отвечает за работу с данными: SELECT, INSERT, UPDATE, DELETE. CREATE и DROP относятся к DDL.', 3, 7, 60, 1, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'SELECT и INSERT', 1),
(@qid, 'UPDATE и DELETE', 1),
(@qid, 'CREATE TABLE', 0),
(@qid, 'DROP DATABASE', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие из перечисленных конструкций в SQL являются агрегатными функциями?', 'COUNT, SUM, AVG, MIN, MAX сворачивают набор строк в одно итоговое значение.', 3, 7, 62, 2, 1, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'COUNT() и SUM()', 1),
(@qid, 'AVG(), MIN() и MAX()', 1),
(@qid, 'WHERE', 0),
(@qid, 'ORDER BY', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Выберите все 4 свойства транзакций из аббревиатуры ACID:', 'ACID расшифровывается как Atomicity, Consistency, Isolation, Durability.', 3, 7, 64, 3, 2, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Atomicity (Атомарность) и Consistency (Согласованность)', 1),
(@qid, 'Isolation (Изолированность) и Durability (Долговечность)', 1),
(@qid, 'Aggregation (Агрегация)', 0),
(@qid, 'Compression (Сжатие)', 0);

INSERT INTO `questions` (`question`, `explanation`, `route_id`, `language_id`, `topic_id`, `experience_level_id`, `difficulty`, `multiple_answers`, `is_active`)
VALUES ('Какие утверждения справедливы для B-Tree индексов в реляционной БД?', 'Индексы ускоряют поиск и чтение (SELECT), но замедляют вставку/обновление/удаление и занимают дополнительную память на диске.', 3, 7, 65, 4, 3, 1, 1);
SET @qid = LAST_INSERT_ID();
INSERT INTO `question_answers` (`question_id`, `answer`, `is_correct`) VALUES
(@qid, 'Ускоряют чтение и фильтрацию (SELECT ... WHERE)', 1),
(@qid, 'Замедляют запись (INSERT / UPDATE / DELETE)', 1),
(@qid, 'Занимают дополнительное место на диске', 1),
(@qid, 'Делают базу данных ненужной', 0);