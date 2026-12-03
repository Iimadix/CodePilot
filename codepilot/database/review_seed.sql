DELETE FROM `review_progress`;
DELETE FROM `review_tasks`;

INSERT INTO `review_tasks` (`id`, `title`, `language_code`, `difficulty`, `category`, `description`, `buggy_code`, `fixed_code`, `issues_json`, `explanation`) VALUES

-- ==========================================
-- C++ (1..3)
-- ==========================================
(1, 'Утечка памяти при работе с массивом', 'cpp', 'Easy', 'Управление памятью',
'Коллега написал функцию выделения массива квадратов и её обработчик. Найдите 2 критические ошибки работы с динамической памятью.',
'int* createSquares(int n) {
    if (n <= 0) return nullptr;
    int* arr = new int[n];
    for (int i = 0; i < n; ++i) {
        arr[i] = i * i;
    }
    return arr;
}
void process(int n) {
    int* data = createSquares(n);
    if (!data) return;
    if (data[0] < 0) return;
    delete data;
}',
'std::vector<int> createSquares(int n) {
    if (n <= 0) return {};
    std::vector<int> arr(n);
    for (int i = 0; i < n; ++i) {
        arr[i] = i * i;
    }
    return arr;
}
// Или при ручном delete:
// delete[] data; (и перед каждым return!)',
'[{"id":1,"lines":[12],"title":"Ранний выход без очистки памяти","question":"Какая проблема возникает при условии if (data[0] < 0) return;?","options":["Утечка памяти: динамический массив data не освобождается перед return","Переменная data обнулится автоматически","Стек переполнится при выходе из функции","Компилятор запретит второй return"],"correct_index":0,"hint":"Сырые указатели не вызывают delete сами при выходе из области видимости."},{"id":2,"lines":[13],"title":"Неправильный оператор освобождения","question":"Что не так со строкой delete data;?","options":["Массив выделен через new[], поэтому нужен delete[] data; иначе будет Undefined Behavior","delete нужно писать до проверки nullptr","Нельзя вызывать delete для указателя типа int*","Оператор delete работает только с глобальными переменными"],"correct_index":0,"hint":"new[] всегда должен идти в паре с delete[]."}]',
'В современном C++ вместо ручных new[]/delete[] лучше использовать std::vector или std::unique_ptr<int[]> (RAII). При ручном управлении каждый ранний return должен освобождать память, а для массивов обязателен delete[].'),

(2, 'Висячая ссылка и лишнее копирование', 'cpp', 'Medium', 'Ссылки и производительность',
'Проведите ревью двух вспомогательных функций: одна работает медленно на больших массивах, а вторая содержит опасное неопределённое поведение.',
'#include <string>
#include <vector>

int sumPositive(std::vector<int> nums) {
    int sum = 0;
    for (int x : nums) {
        if (x > 0) sum += x;
    }
    return sum;
}

const std::string& makeGreeting(const std::string& name) {
    std::string msg = "Hello, " + name;
    return msg;
}',
'#include <string>
#include <vector>

int sumPositive(const std::vector<int>& nums) {
    int sum = 0;
    for (int x : nums) {
        if (x > 0) sum += x;
    }
    return sum;
}

std::string makeGreeting(const std::string& name) {
    return "Hello, " + name;
}',
'[{"id":1,"lines":[4],"title":"Копирование большого контейнера","question":"Как оптимизировать сигнатуру функции sumPositive?","options":["Передавать по константной ссылке: const std::vector<int>& nums","Заменить int на double","Передавать вектор через void*","Объявить переменную sum как static"],"correct_index":0,"hint":"Сейчас при каждом вызове происходит полное копирование всех элементов вектора."},{"id":2,"lines":[12,13,14],"title":"Возврат ссылки на локальный объект","question":"Почему функция makeGreeting вызывает Undefined Behavior?","options":["Она возвращает ссылку на локальную переменную msg, которая уничтожится при выходе из функции","Оператор + нельзя использовать для std::string","Параметр name должен передаваться по значению","Строку нужно было объявить через char*"],"correct_index":0,"hint":"После return стек функции очищается, и ссылка начинает указывать на мусор."}]',
'Контейнеры для чтения в C++ передают как const T&. А возвращать из функции локальные объекты нужно по значению (сработает move-семантика / NRVO), но ни в коем случае не по ссылке.'),

(3, 'Полиморфизм и удаление элементов вектора', 'cpp', 'Hard', 'ООП и STL',
'В этом коде есть классическая утечка при наследовании и падение при удалении элементов из std::vector в цикле.',
'#include <vector>
class Base {
public:
    ~Base() {}
};
class Derived : public Base {
    int* buf = new int[100];
public:
    ~Derived() { delete[] buf; }
};
void removeEvens(std::vector<int>& v) {
    for (auto it = v.begin(); it != v.end(); ++it) {
        if (*it % 2 == 0) v.erase(it);
    }
}',
'#include <vector>
class Base {
public:
    virtual ~Base() = default;
};
class Derived : public Base {
    int* buf = new int[100];
public:
    ~Derived() override { delete[] buf; }
};
void removeEvens(std::vector<int>& v) {
    for (auto it = v.begin(); it != v.end(); ) {
        if (*it % 2 == 0) it = v.erase(it);
        else ++it;
    }
}',
'[{"id":1,"lines":[4],"title":"Невиртуальный деструктор базового класса","question":"Что произойдёт при удалении объекта Derived через указатель Base*?","options":["Вызовется только ~Base(), а ~Derived() не запустится — произойдёт утечка buf","Компилятор автоматически сделает все деструкторы виртуальными","Программа удалит оба класса без проблем","Произойдёт ошибка компиляции"],"correct_index":0,"hint":"Для полиморфного удаления базовый деструктор обязан быть virtual."},{"id":2,"lines":[12,13],"title":"Инвалидация итератора в цикле","question":"В чём ошибка цикла удаления чётных чисел из вектора?","options":["v.erase(it) инвалидирует итератор it, а последующий ++it приводит к UB и пропуску элементов","Метод erase удаляет все элементы сразу","Нельзя использовать авто-выведение типов auto","Цикл должен идти с конца до v.begin() без условия"],"correct_index":0,"hint":"Метод erase возвращает новый валидный итератор на следующий элемент."}]',
'У полиморфного базового класса всегда объявляйте virtual ~Base(). При удалении из std::vector в цикле обновляйте итератор: it = v.erase(it), либо используйте std::erase_if (C++20).'),

-- ==========================================
-- C# (4..6)
-- ==========================================
(4, 'Сборка отчёта и запись в файл', 'csharp', 'Easy', 'Память и ресурсы',
'Метод генерирует текстовый отчёт по большому списку строк и сохраняет его на диск. Найдите 2 проблемы.',
'public string BuildReport(List<string> rows) {
    string result = "";
    foreach (var r in rows) {
        result += r + "\n";
    }
    var writer = new StreamWriter("report.txt");
    writer.Write(result);
    return result;
}',
'public string BuildReport(List<string> rows) {
    var sb = new StringBuilder();
    foreach (var r in rows) {
        sb.AppendLine(r);
    }
    var result = sb.ToString();
    using (var writer = new StreamWriter("report.txt")) {
        writer.Write(result);
    }
    return result;
}',
'[{"id":1,"lines":[2,3,4],"title":"Лишние аллокации строк","question":"Почему цикл с result += r + \"\\n\" плох на больших объёмах данных?","options":["Строки в C# неизменяемы: на каждой итерации создаётся новая строка, давая O(n^2) аллокаций. Нужен StringBuilder","Цикл foreach работает в 10 раз медленнее for","Символ \\n запрещён в Windows","Переменная result должна быть типа char[]"],"correct_index":0,"hint":"String — immutable ссылочный тип."},{"id":2,"lines":[6,7],"title":"Утечка неуправляемого ресурса","question":"Что не так с созданием и записью через StreamWriter?","options":["StreamWriter реализует IDisposable, но не обёрнут в using — файл останется заблокированным, а буфер может не записаться","StreamWriter нельзя создавать с относительным путём","Нужно сначала удалить файл перед записью","Метод Write работает только с числами"],"correct_index":0,"hint":"Ресурсы IDisposable нужно освобождать через блок using."}]',
'Для склейки строк в цикле используйте StringBuilder, а для любых потоков ввода-вывода (StreamWriter, FileStream) — конструкцию using, гарантирующую вызов Dispose().'),

(5, 'Ошибки асинхронности в сервисе', 'csharp', 'Medium', 'Async / Await',
'Взгляните на сервис работы с пользователями. Здесь допущены две классические ошибки асинхронного программирования в .NET.',
'public class UserService {
    public async void SaveUserAsync(User u) {
        await _repo.SaveAsync(u);
    }
    public User GetProfile(int id) {
        var user = _repo.FindByIdAsync(id).Result;
        return user;
    }
}',
'public class UserService {
    public async Task SaveUserAsync(User u) {
        await _repo.SaveAsync(u);
    }
    public async Task<User> GetProfileAsync(int id) {
        var user = await _repo.FindByIdAsync(id);
        return user;
    }
}',
'[{"id":1,"lines":[2],"title":"Использование async void","question":"Чем опасен метод public async void SaveUserAsync?","options":["Его нельзя дождаться через await, а неперехваченное исключение внутри обрушит всё приложение","Ключевое слово async нельзя писать перед void","Метод выполнится синхронно в главном потоке","Такие методы не имеют доступа к _repo"],"correct_index":0,"hint":"async void допустим только для обработчиков событий UI."},{"id":2,"lines":[6],"title":"Синхронная блокировка .Result","question":"К чему приводит обращение к .Result у Task внутри GetProfile?","options":["К блокировке потока и высокому риску Deadlock при наличии SynchronizationContext","Компилятор выдаст ошибку синтаксиса","База данных очистится после первого запроса","Task вернёт null вместо пользователя"],"correct_index":0,"hint":"Никогда не смешивайте синхронное ожидание (.Result/.Wait()) с асинхронным кодом."}]',
'Все асинхронные методы должны возвращать Task или Task<T> (никаких async void). Вместо .Result/.Wait() всегда используйте await по всей цепочке вызовов.'),

(6, 'Нагрузка на БД и сокеты в ASP.NET', 'csharp', 'Hard', 'Производительность и EF Core',
'Метод проверяет внешний API и возвращает оплаченные заказы пользователя. Найдите 2 серьёзные архитектурные проблемы.',
'public async Task<List<Order>> GetPaidOrdersAsync(int userId) {
    using (var client = new HttpClient()) {
        await client.GetAsync("https://api.local/ping");
    }
    var allOrders = _db.Orders.ToList();
    return allOrders.Where(o => o.UserId == userId && o.IsPaid).ToList();
}',
'public async Task<List<Order>> GetPaidOrdersAsync(int userId) {
    var client = _httpClientFactory.CreateClient();
    await client.GetAsync("https://api.local/ping");

    return await _db.Orders
        .Where(o => o.UserId == userId && o.IsPaid)
        .ToListAsync();
}',
'[{"id":1,"lines":[2],"title":"Создание HttpClient в using","question":"Почему создавать new HttpClient() на каждый запрос — плохая практика в .NET?","options":["Сокеты остаются в состоянии TIME_WAIT после Dispose(), что приводит к исчерпанию портов (Socket Exhaustion)","HttpClient не поддерживает HTTPS внутри using","using запрещён в асинхронных методах","HttpClient утекает в LOH при каждом запросе"],"correct_index":0,"hint":"В .NET для HttpClient используют IHttpClientFactory или переиспользуемый экземпляр."},{"id":2,"lines":[5,6],"title":"Материализация всей таблицы до фильтрации","question":"Что не так со строками _db.Orders.ToList() и последующим .Where()?","options":["ToList() выгружает ВСЮ таблицу Orders в оперативную память, и Where фильтрует её уже в C# вместо SQL-запроса","IQueryable не поддерживает оператор &&","Метод Where нужно вызывать два раза","ToList() удаляет оплаченные заказы из кэша"],"correct_index":0,"hint":"Сначала стройте запрос через Where (IQueryable), а ToListAsync() вызывайте в самом конце."}]',
'Используйте IHttpClientFactory для HTTP-запросов и всегда фильтруйте данные на стороне БД (IQueryable + Where) до вызова ToListAsync().'),

-- ==========================================
-- Python (7..9)
-- ==========================================
(7, 'Коварные аргументы и перехват ошибок', 'python', 'Easy', 'Основы Python',
'Разработчик написал функции добавления тега и парсинга возраста. Найдите 2 классические ошибки Python.',
'def add_tag(tag, tags=[]):
    tags.append(tag)
    return tags

def parse_age(raw):
    try:
        return int(raw)
    except:
        return 0',
'def add_tag(tag, tags=None):
    if tags is None:
        tags = []
    tags.append(tag)
    return tags

def parse_age(raw):
    try:
        return int(raw)
    except (ValueError, TypeError):
        return 0',
'[{"id":1,"lines":[1],"title":"Изменяемый аргумент по умолчанию","question":"Что пойдёт не так при повторных вызовах add_tag(\"py\") и add_tag(\"js\")?","options":["Список tags=[] создаётся один раз при объявлении функции и будет общим для всех вызовов","Python выдаст SyntaxError при запуске","Список будет автоматически очищаться внутри функции","Нельзя использовать [] в первом или втором аргументе"],"correct_index":0,"hint":"Mutable default value вычисляется один раз на этапе def."},{"id":2,"lines":[8],"title":"Голый блок except","question":"Почему конструкция except: без указания типа ошибки считается антипаттерном?","options":["Она перехватывает вообще всё, включая KeyboardInterrupt, SystemExit и скрывает реальные баги","Она замедляет выполнение try в 10 раз","В Python 3 блок except без скобок запрещён","Функция перестанет возвращать числа типа int"],"correct_index":0,"hint":"Перехватывайте только конкретные ожидаемые исключения (ValueError, TypeError)."}]',
'Никогда не используйте изменяемые объекты (list, dict, set) в качестве значений по умолчанию — ставьте None. И всегда указывайте конкретные классы исключений в except.'),

(8, 'Блокировка Event Loop и поиск O(n²)', 'python', 'Medium', 'Asyncio и алгоритмы',
'Асинхронная функция фильтрует элементы по чёрному списку. Найдите проблему в асинхронности и узкое место по скорости.',
'import asyncio, time

async def fetch_and_filter(items, banned_list):
    time.sleep(1)
    res = []
    for item in items:
        if item not in banned_list:
            res.append(item)
    return res',
'import asyncio

async def fetch_and_filter(items, banned_list):
    await asyncio.sleep(1)
    banned_set = set(banned_list)
    return [item for item in items if item not in banned_set]',
'[{"id":1,"lines":[4],"title":"Синхронная пауза в корутине","question":"Как влияет time.sleep(1) внутри async def на работу всего сервера?","options":["Блокирует весь поток Event Loop — все остальные корутины останавливаются. Нужен await asyncio.sleep(1)","Никак, async def сам превращает time.sleep в асинхронный","Пауза пропустится без ожидания","Выбросит исключение RuntimeError"],"correct_index":0,"hint":"Event Loop работает в одном потоке."},{"id":2,"lines":[6,7],"title":"Линейный поиск в цикле","question":"Как ускорить проверку item not in banned_list?","options":["Преобразовать banned_list в set() заранее, чтобы поиск был за O(1) вместо O(n)","Использовать кортеж tuple вместо списка","Заменить цикл for на while","Сортировать banned_list на каждой итерации"],"correct_index":0,"hint":"В Python поиск в set/dict происходит по хэшу за O(1)."}]',
'Внутри корутин нельзя вызывать блокирующие I/O или time.sleep() — используйте await asyncio.sleep(). А для частой проверки вхождения элементов всегда переводите список во множество set.'),

(9, 'Ловушка замыканий и работа с файлом', 'python', 'Hard', 'Замыкания и ресурсы',
'В этом коде функция создаёт список умножителей и читает файл конфигурации. Найдите 2 скрытые проблемы.',
'def build_multipliers():
    return [lambda x: x * i for i in range(5)]

def read_config(path):
    f = open(path, "r")
    data = f.read()
    f.close()
    return data',
'def build_multipliers():
    return [lambda x, i=i: x * i for i in range(5)]

def read_config(path):
    with open(path, "r", encoding="utf-8") as f:
        return f.read()',
'[{"id":1,"lines":[2],"title":"Позднее связывание (Late Binding)","question":"Что вернут все 5 лямбда-функций при вызове, например, m[0](10)?","options":["Все вернут 40 (x * 4), так как переменная i берётся по ссылке уже после окончания цикла","Вернут 0, 10, 20, 30, 40 как и задумано","Выдаст NameError: i is not defined","Список окажется пустым"],"correct_index":0,"hint":"Чтобы зафиксировать текущее i на каждой итерации, используют параметр по умолчанию i=i."},{"id":2,"lines":[5,6,7],"title":"Открытие файла без контекстного менеджера","question":"В чём риск чтения файла через open() и ручной вызов f.close()?","options":["Если f.read() выбросит исключение, строка f.close() не выполнится и файл останется открытым. Нужен блок with","Метод f.read() не работает без кодировки binary","Функция open() автоматически удаляет файл после закрытия","Python не позволяет вызывать close() внутри функций"],"correct_index":0,"hint":"Используйте with open(...) as f: для гарантированного закрытия."}]',
'Замыкания в Python ищут переменную в момент вызова (Late Binding), поэтому в циклах используйте i=i. А файлы и соединения всегда открывайте через менеджер контекста with.'),

-- ==========================================
-- JavaScript (10..12)
-- ==========================================
(10, 'Неявное приведение и странная сортировка', 'js', 'Easy', 'Основы JS',
'Две простые утилиты на JavaScript работают с неожиданными багами на реальных данных. Найдите оба косяка.',
'function isZeroOrEmpty(val) {
    return val == 0;
}

function sortNumbers(arr) {
    return arr.sort();
}',
'function isZero(val) {
    return val === 0;
}

function sortNumbers(arr) {
    return [...arr].sort((a, b) => a - b);
}',
'[{"id":1,"lines":[2],"title":"Нестрогое равенство ==","question":"Почему val == 0 даёт опасные ложные срабатывания?","options":["Оператор == делает неявное приведение типов: false, \"\" и пробелы тоже будут равны 0. Нужно строгое ===","Оператор == работает только со строками","В JS число 0 всегда равно null","Нужно использовать одиночное ="],"correct_index":0,"hint":"Всегда используйте === в JavaScript."},{"id":2,"lines":[6],"title":"Сортировка без компаратора","question":"Что вернёт sortNumbers([10, 2, 1]) в текущем виде?","options":["[1, 10, 2], так как без функции сравнения .sort() сортирует элементы как строки, плюс мутирует исходный массив","[1, 2, 10] — всё отсортируется верно","Выдаст TypeError","Отсортирует в обратном порядке [10, 2, 1]"],"correct_index":0,"hint":"Для чисел обязательно передавать компаратор (a, b) => a - b и лучше копировать массив."}]',
'Избегайте == в пользу строгого ===. И помните, что Array.prototype.sort() по умолчанию приводит элементы к строкам (по таблице UTF-16) и изменяет исходный массив на месте.'),

(11, 'XSS-уязвимость и утечка таймера', 'js', 'Medium', 'Браузер и безопасность',
'Код отрисовывает комментарии пользователей и запускает часы в интерфейсе. Найдите уязвимость безопасности и утечку памяти.',
'function renderComment(boxEl, author, text) {
    boxEl.innerHTML = "<b>" + author + "</b>: " + text;
}

function startAutoRefresh(el) {
    setInterval(() => {
        el.textContent = new Date().toLocaleTimeString();
    }, 1000);
}',
'function renderComment(boxEl, author, text) {
    boxEl.textContent = "";
    const b = document.createElement("b");
    b.textContent = author;
    boxEl.append(b, ": " + text);
}

function startAutoRefresh(el) {
    const id = setInterval(() => {
        if (!el.isConnected) return clearInterval(id);
        el.textContent = new Date().toLocaleTimeString();
    }, 1000);
    return id;
}',
'[{"id":1,"lines":[2],"title":"Уязвимость XSS через innerHTML","question":"Чем опасна вставка author и text напрямую через innerHTML?","options":["XSS-атакой: злоумышленник может передать HTML/JS-теги (например <img onerror=...>), и код выполнится у всех пользователей","innerHTML не поддерживает русские буквы","innerHTML работает в 100 раз медленнее alert","Свойство innerHTML доступно только в Node.js"],"correct_index":0,"hint":"Никогда не вставляйте неэкранированный пользовательский ввод в innerHTML."},{"id":2,"lines":[6,7,8],"title":"Неуправляемый setInterval","question":"Какая проблема с вызовом setInterval без сохранения его идентификатора?","options":["Таймер невозможно остановить (clearInterval): при повторном запуске или удалении элемента из DOM возникает утечка памяти","setInterval запускается только один раз","Функция new Date() не работает внутри стрелочных функций","Интервал 1000 мс запрещён в браузерах"],"correct_index":0,"hint":"Сохраняйте возвращаемый ID таймера для последующей очистки."}]',
'Используйте textContent (или экранирование) вместо innerHTML при выводе данных от пользователя. А любой setInterval должен иметь механизм остановки через clearInterval.'),

(12, 'Проверка объекта и медленные запросы', 'js', 'Hard', 'Асинхронность и типы',
'Проверьте утилиту проверки типа и функцию загрузки списка пользователей по их ID.',
'function isPlainObject(val) {
    return typeof val === "object";
}

async function loadAllUsers(ids) {
    const users = [];
    for (const id of ids) {
        const res = await fetch("/api/users/" + id);
        users.push(await res.json());
    }
    return users;
}',
'function isPlainObject(val) {
    return typeof val === "object" && val !== null && !Array.isArray(val);
}

async function loadAllUsers(ids) {
    const requests = ids.map(id =>
        fetch("/api/users/" + id).then(res => res.json())
    );
    return Promise.all(requests);
}',
'[{"id":1,"lines":[2],"title":"Ошибка с typeof null","question":"Что вернёт isPlainObject(null) и isPlainObject([1, 2])?","options":["Оба вернут true, так как в JS typeof null === \"object\" и typeof [] === \"object\"","Оба вернут false","Выдаст ReferenceError","Вернёт \"undefined\""],"correct_index":0,"hint":"Обязательно проверяйте val !== null и !Array.isArray(val)."},{"id":2,"lines":[7,8,9],"title":"Водопад из последовательных await","question":"Почему цикл for с await работает медленно и как его исправить?","options":["Запросы идут строго по очереди, суммируя время ожидания. Независимые запросы нужно запускать параллельно через Promise.all","fetch нельзя использовать внутри цикла for","await можно писать только 1 раз на весь файл","Массив users нужно объявить через var"],"correct_index":0,"hint":"Promise.all позволяет отправить все запросы одновременно."}]',
'Помните об историческом баге JS: typeof null === "object". А независимые асинхронные операции в цикле не стоит выстраивать в очередь — используйте Promise.all или Promise.allSettled.'),

-- ==========================================
-- SQL (13..15)
-- ==========================================
(13, 'Ловушки NULL и агрегации', 'sql', 'Easy', 'Основы SQL',
'Аналитик написал запрос, чтобы выбрать пользователей с непустым промокодом и суммой заказов больше 1000, но запрос падает или возвращает 0 строк.',
'SELECT user_id, SUM(amount) AS total
FROM orders
WHERE discount_code != NULL
  AND SUM(amount) > 1000
GROUP BY user_id;',
'SELECT user_id, SUM(amount) AS total
FROM orders
WHERE discount_code IS NOT NULL
GROUP BY user_id
HAVING SUM(amount) > 1000;',
'[{"id":1,"lines":[3],"title":"Сравнение с NULL через !=","question":"Почему условие WHERE discount_code != NULL работает неверно?","options":["Любое сравнение с NULL через = или != возвращает UNKNOWN (строки отсеются). Нужно IS NOT NULL","NULL в SQL пишется в кавычках ''NULL''","Символ != не поддерживается ни в одной СУБД","В WHERE нельзя проверять строковые поля"],"correct_index":0,"hint":"Для проверки на пустоту в SQL есть только IS NULL и IS NOT NULL."},{"id":2,"lines":[4],"title":"Агрегатная функция в WHERE","question":"Почему нельзя писать AND SUM(amount) > 1000 внутри блока WHERE?","options":["WHERE фильтрует строки ДО группировки и не знает про SUM(). Условие на агрегаты нужно перенести в HAVING после GROUP BY","Функция SUM работает только с датами","Алиас total нужно писать в WHERE вместо SUM","В SQL вообще нельзя фильтровать суммы"],"correct_index":0,"hint":"Порядок выполнения: WHERE -> GROUP BY -> HAVING."}]',
'В SQL нельзя сравнивать с NULL через = или != (используйте IS NULL / IS NOT NULL). Фильтрация по результатам агрегатных функций выполняется только в HAVING после GROUP BY.'),

(14, 'Убийца индексов и лишняя сортировка', 'sql', 'Medium', 'Оптимизация SQL',
'Запрос собирает статьи за 2026 год из двух непересекающихся таблиц, но на таблице с миллионами строк он тормозит. Найдите 2 причины.',
'SELECT id, title FROM articles
WHERE YEAR(created_at) = 2026
UNION
SELECT id, title FROM archived_articles
WHERE YEAR(created_at) = 2026;',
'SELECT id, title FROM articles
WHERE created_at >= ''2026-01-01'' AND created_at < ''2027-01-01''
UNION ALL
SELECT id, title FROM archived_articles
WHERE created_at >= ''2026-01-01'' AND created_at < ''2027-01-01'';',
'[{"id":1,"lines":[2,5],"title":"Функция над индексированным столбцом","question":"Почему WHERE YEAR(created_at) = 2026 мешает производительности?","options":["Вызов функции на столбце не даёт СУБД использовать B-Tree индекс (происходит Full Scan). Лучше проверка диапазоном >= и <","Функция YEAR() возвращает дату в текстовом формате","В одном запросе нельзя использовать больше одного WHERE","Число 2026 нужно брать в кавычки"],"correct_index":0,"hint":"Запрос должен быть SARGable — колонка слева должна оставаться \"чистой\" без функций."},{"id":2,"lines":[3],"title":"Медленный UNION вместо UNION ALL","question":"Зачем в этом запросе стоит заменить UNION на UNION ALL?","options":["UNION запускает дорогую сортировку и удаление дубликатов; если таблицы не пересекаются, UNION ALL просто склеит строки в разы быстрее","UNION удаляет первую строку каждой таблицы","UNION ALL автоматически создаёт индексы","UNION работает только для числовых полей"],"correct_index":0,"hint":"Когда дубликаты невозможны или не мешают, UNION ALL намного быстрее."}]',
'Не оборачивайте индексированные колонки в функции внутри WHERE — используйте диапазоны дат. И всегда предпочитайте UNION ALL обычному UNION, если не требуется дедупликация.'),

(15, 'Гонка баланса и подвох NOT IN', 'sql', 'Hard', 'Транзакции и целостность',
'В коде ниже списание баланса и поиск незаблокированных пользователей содержат 2 критических бага, опасных в продакшене.',
'-- Шаг 1: чтение баланса в коде
SELECT balance FROM wallets WHERE user_id = 5;
-- Шаг 2: если balance >= 100, списываем:
UPDATE wallets SET balance = balance - 100 WHERE user_id = 5;

SELECT name FROM users
WHERE id NOT IN (SELECT user_id FROM blocked_users);',
'BEGIN;
UPDATE wallets
SET balance = balance - 100
WHERE user_id = 5 AND balance >= 100;
COMMIT;

SELECT u.name FROM users u
WHERE NOT EXISTS (
    SELECT 1 FROM blocked_users b WHERE b.user_id = u.id
);',
'[{"id":1,"lines":[2,4],"title":"Race Condition при списании","question":"Что случится, если два параллельных запроса одновременно проверят баланс = 100 и выполнят этот UPDATE?","options":["Оба увидят 100 и спишут по 100 — баланс уйдёт в -100! Нужно атомарное условие WHERE user_id = 5 AND balance >= 100 (или транзакция с FOR UPDATE)","База данных сама заблокирует второй запрос на этапе SELECT","Второй запрос автоматически отменится с ошибкой синтаксиса","UPDATE обновит только положительный остаток"],"correct_index":0,"hint":"Между SELECT и UPDATE состояние данных может успеть измениться другим потоком."},{"id":2,"lines":[7],"title":"Ловушка NOT IN с NULL","question":"Что вернёт запрос, если в таблице blocked_users хотя бы у одной строки user_id равен NULL?","options":["Вернёт 0 строк! В SQL x NOT IN (1, NULL) всегда даёт UNKNOWN. Надёжнее использовать NOT EXISTS","Вернёт всех пользователей, кроме NULL","NULL автоматически проигнорируется подзапросом","СУБД удалит строки с NULL"],"correct_index":0,"hint":"NOT IN (a, NULL) раскрывается как x != a AND x != NULL -> UNKNOWN."}]',
'Проверку достаточности средств включайте прямо в UPDATE (... AND balance >= 100) или блокируйте строку через SELECT ... FOR UPDATE в транзакции. А вместо NOT IN на nullable-столбцах всегда используйте NOT EXISTS.');