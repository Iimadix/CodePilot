DELETE FROM `coding_submissions`;
DELETE FROM `coding_test_cases`;
DELETE FROM `coding_task_templates`;
DELETE FROM `coding_tasks`;

-- ==========================================
-- 1. АЛГОРИТМИЧЕСКИЕ ЗАДАЧИ (1..20)
-- ==========================================

INSERT INTO `coding_tasks` (`id`, `title`, `slug`, `task_type`, `difficulty`, `category`, `description`, `examples_json`, `constraints_text`) VALUES
(1, 'Сумма двух чисел (Two Sum)', 'two-sum', 'algorithm', 'Easy', 'Массивы и хэш-таблицы',
'Дан массив целых чисел `nums` и целое число `target`. Верните индексы двух чисел так, чтобы их сумма равнялась `target`.\n\nГарантируется, что существует ровно одно решение, и нельзя использовать один и тот же элемент дважды. Верните индексы в порядке возрастания.',
'[{"input":"nums = [2, 7, 11, 15], target = 9","output":"[0, 1]","explain":"nums[0] + nums[1] == 9"},{"input":"nums = [3, 2, 4], target = 6","output":"[1, 2]"}]',
'2 <= len(nums) <= 10^4; -10^9 <= nums[i] <= 10^9'),

(2, 'Проверка палиндрома', 'valid-palindrome', 'algorithm', 'Easy', 'Строки',
'Дана строка `s`. Определите, является ли она палиндромом, если учитывать только латинские буквы и цифры и игнорировать регистр символов.',
'[{"input":"s = \"A man, a plan, a canal: Panama\"","output":"true","explain":"После очистки: \"amanaplanacanalpanama\""},{"input":"s = \"race a car\"","output":"false"}]',
'1 <= len(s) <= 2 * 10^5; строка состоит из печатных ASCII-символов'),

(3, 'Лучшее время для покупки акций', 'best-time-to-buy-and-sell-stock', 'algorithm', 'Easy', 'Массивы',
'Дан массив `prices`, где `prices[i]` — цена акции в `i`-й день. Вы хотите максимизировать прибыль, выбрав один день для покупки и другой будущий день для продажи.\n\nВерните максимальную прибыль. Если прибыль получить нельзя, верните `0`.',
'[{"input":"prices = [7, 1, 5, 3, 6, 4]","output":"5","explain":"Купить во 2-й день (цена 1), продать в 5-й (цена 6)"},{"input":"prices = [7, 6, 4, 3, 1]","output":"0"}]',
'1 <= len(prices) <= 10^5; 0 <= prices[i] <= 10^4'),

(4, 'Валидные скобки', 'valid-parentheses', 'algorithm', 'Easy', 'Стек',
'Дана строка `s`, содержащая только символы `(`, `)`, `{`, `}`, `[`, `]`. Определите, является ли последовательность скобок корректной.\n\nОткрытая скобка должна закрываться скобкой того же типа в правильном порядке.',
'[{"input":"s = \"()\"","output":"true"},{"input":"s = \"()[]{}\"","output":"true"},{"input":"s = \"(]\"","output":"false"}]',
'1 <= len(s) <= 10^4'),

(5, 'Проверка анаграммы', 'valid-anagram', 'algorithm', 'Easy', 'Строки и хэш-таблицы',
'Даны две строки `s` и `t`. Верните `true`, если `t` является анаграммой `s`, и `false` в противном случае.',
'[{"input":"s = \"anagram\", t = \"nagaram\"","output":"true"},{"input":"s = \"rat\", t = \"car\"","output":"false"}]',
'1 <= len(s), len(t) <= 5 * 10^4; строчные латинские буквы'),

(6, 'Бинарный поиск', 'binary-search', 'algorithm', 'Easy', 'Бинарный поиск',
'Дан отсортированный по возрастанию массив целых чисел `nums` и число `target`. Напишите алгоритм поиска со сложностью O(log n), который вернёт индекс `target` или `-1`, если элемент не найден.',
'[{"input":"nums = [-1, 0, 3, 5, 9, 12], target = 9","output":"4"},{"input":"nums = [-1, 0, 3, 5, 9, 12], target = 2","output":"-1"}]',
'1 <= len(nums) <= 10^4; все числа в nums уникальны'),

(7, 'Пропущенное число', 'missing-number', 'algorithm', 'Easy', 'Массивы и математика',
'Дан массив `nums`, содержащий `n` различных чисел из диапазона `[0, n]`. Найдите единственное число из этого диапазона, которое отсутствует в массиве.',
'[{"input":"nums = [3, 0, 1]","output":"2"},{"input":"nums = [0, 1]","output":"2"}]',
'n == len(nums); 1 <= n <= 10^4'),

(8, 'Переместить нули в конец', 'move-zeroes', 'algorithm', 'Easy', 'Два указателя',
'Дан массив целых чисел `nums`. Верните новый массив, в котором все нули перемещены в конец, а относительный порядок остальных элементов сохранён.',
'[{"input":"nums = [0, 1, 0, 3, 12]","output":"[1, 3, 12, 0, 0]"},{"input":"nums = [0]","output":"[0]"}]',
'1 <= len(nums) <= 10^4'),

(9, 'Максимальный подмассив', 'maximum-subarray', 'algorithm', 'Medium', 'Динамическое программирование',
'Дан целочисленный массив `nums`. Найдите непустой непрерывный подмассив с наибольшей суммой элементов и верните эту сумму.',
'[{"input":"nums = [-2, 1, -3, 4, -1, 2, 1, -5, 4]","output":"6","explain":"Подмассив [4, -1, 2, 1] даёт сумму 6"},{"input":"nums = [1]","output":"1"}]',
'1 <= len(nums) <= 10^5; -10^4 <= nums[i] <= 10^4'),

(10, 'Группировка анаграмм', 'group-anagrams', 'algorithm', 'Medium', 'Хэш-таблицы',
'Дан массив строк `strs`. Сгруппируйте анаграммы вместе.\n\nДля однозначности проверки: отсортируйте строки внутри каждой группы по алфавиту, а сами группы — по первому элементу.',
'[{"input":"strs = [\"eat\", \"tea\", \"tan\", \"ate\", \"nat\", \"bat\"]","output":"[[\"ate\", \"eat\", \"tea\"], [\"bat\"], [\"nat\", \"tan\"]]"},{"input":"strs = [\"\"]","output":"[[\"\"]]"}]',
'1 <= len(strs) <= 10^4; 0 <= len(strs[i]) <= 100'),

(11, 'K самых частых элементов', 'top-k-frequent-elements', 'algorithm', 'Medium', 'Хэш-таблицы',
'Дан массив целых чисел `nums` и число `k`. Верните `k` наиболее часто встречающихся элементов.\n\nВерните результирующий массив, отсортированный по возрастанию.',
'[{"input":"nums = [1, 1, 1, 2, 2, 3], k = 2","output":"[1, 2]"},{"input":"nums = [1], k = 1","output":"[1]"}]',
'1 <= len(nums) <= 10^5; гарантируется уникальность ответа'),

(12, 'Произведение массива кроме себя', 'product-of-array-except-self', 'algorithm', 'Medium', 'Массивы',
'Дан массив `nums`. Верните массив `answer` такой, что `answer[i]` равен произведению всех элементов `nums`, кроме `nums[i]`.\n\nПостарайтесь решить за O(n) без использования операции деления.',
'[{"input":"nums = [1, 2, 3, 4]","output":"[24, 12, 8, 6]"},{"input":"nums = [-1, 1, 0, -3, 3]","output":"[0, 0, 9, 0, 0]"}]',
'2 <= len(nums) <= 10^5; произведение гарантированно помещается в 32-битное число'),

(13, 'Длиннейшая подстрока без повторов', 'longest-substring-without-repeating', 'algorithm', 'Medium', 'Скользящее окно',
'Дана строка `s`. Найдите длину самой длинной подстроки без повторяющихся символов.',
'[{"input":"s = \"abcabcbb\"","output":"3","explain":"Ответ \"abc\", длина 3"},{"input":"s = \"bbbbb\"","output":"1"}]',
'0 <= len(s) <= 5 * 10^4'),

(14, 'Контейнер с наибольшим объёмом воды', 'container-with-most-water', 'algorithm', 'Medium', 'Два указателя',
'Дан массив целых чисел `height` длины `n`. Нарисованы `n` вертикальных линий, где концы `i`-й линии находятся в `(i, 0)` и `(i, height[i])`.\n\nНайдите две линии, которые вместе с осью X образуют контейнер, вмещающий максимальное количество воды.',
'[{"input":"height = [1, 8, 6, 2, 5, 4, 8, 3, 7]","output":"49"},{"input":"height = [1, 1]","output":"1"}]',
'2 <= len(height) <= 10^5'),

(15, 'Объединение интервалов', 'merge-intervals', 'algorithm', 'Medium', 'Интервалы',
'Дан массив интервалов `intervals`, где `intervals[i] = [start_i, end_i]`. Объедините все пересекающиеся интервалы и верните массив непересекающихся интервалов, отсортированный по началу.',
'[{"input":"intervals = [[1,3],[2,6],[8,10],[15,18]]","output":"[[1,6],[8,10],[15,18]]"},{"input":"intervals = [[1,4],[4,5]]","output":"[[1,5]]"}]',
'1 <= len(intervals) <= 10^4'),

(16, 'Поиск в сдвинутом массиве', 'search-in-rotated-sorted-array', 'algorithm', 'Medium', 'Бинарный поиск',
'Отсортированный массив уникальных чисел `nums` был циклически сдвинут на неизвестное число позиций. Найдите индекс элемента `target` за O(log n) или верните `-1`.',
'[{"input":"nums = [4, 5, 6, 7, 0, 1, 2], target = 0","output":"4"},{"input":"nums = [4, 5, 6, 7, 0, 1, 2], target = 3","output":"-1"}]',
'1 <= len(nums) <= 5000'),

(17, 'Сбор дождевой воды', 'trapping-rain-water', 'algorithm', 'Hard', 'Два указателя',
'Дан массив неотрицательных целых чисел `height`, описывающий карту высот столбцов шириной 1. Вычислите, сколько воды сможет удержаться между столбцами после дождя.',
'[{"input":"height = [0,1,0,2,1,0,1,3,2,1,2,1]","output":"6"},{"input":"height = [4,2,0,3,2,5]","output":"9"}]',
'1 <= len(height) <= 2 * 10^4'),

(18, 'Наибольшая возрастающая подпоследовательность', 'longest-increasing-subsequence', 'algorithm', 'Hard', 'Динамическое программирование',
'Дан целочисленный массив `nums`. Верните длину самой длинной строго возрастающей подпоследовательности (элементы не обязаны идти подряд).',
'[{"input":"nums = [10, 9, 2, 5, 3, 7, 101, 18]","output":"4","explain":"Например [2, 3, 7, 101]"},{"input":"nums = [0, 1, 0, 3, 2, 3]","output":"4"}]',
'1 <= len(nums) <= 2500'),

(19, 'Расстояние редактирования (Левенштейн)', 'edit-distance', 'algorithm', 'Hard', 'Динамическое программирование',
'Даны две строки `word1` и `word2`. Найдите минимальное количество операций (вставка символа, удаление символа, замена символа), чтобы превратить `word1` в `word2`.',
'[{"input":"word1 = \"horse\", word2 = \"ros\"","output":"3"},{"input":"word1 = \"intention\", word2 = \"execution\"","output":"5"}]',
'0 <= len(word1), len(word2) <= 500'),

(20, 'Медиана двух отсортированных массивов', 'median-of-two-sorted-arrays', 'algorithm', 'Hard', 'Бинарный поиск',
'Даны два отсортированных массива `nums1` и `nums2`. Найдите медиану объединённого отсортированного массива.',
'[{"input":"nums1 = [1, 3], nums2 = [2]","output":"2.0"},{"input":"nums1 = [1, 2], nums2 = [3, 4]","output":"2.5"}]',
'0 <= len(nums1), len(nums2) <= 1000; len(nums1) + len(nums2) >= 1');


-- ==========================================
-- 2. ШАБЛОНЫ КОДА (PYTHON и JS для 1..20)
-- ==========================================

INSERT INTO `coding_task_templates` (`task_id`, `language_code`, `function_name`, `starter_code`) VALUES
(1, 'python', 'two_sum', 'def two_sum(nums, target):\n    # Верните список из двух индексов [i, j]\n    pass\n'),
(1, 'js', 'twoSum', 'function twoSum(nums, target) {\n    // Верните массив из двух индексов [i, j]\n    \n}\n'),

(2, 'python', 'is_palindrome', 'def is_palindrome(s):\n    # Верните True или False\n    pass\n'),
(2, 'js', 'isPalindrome', 'function isPalindrome(s) {\n    // Верните true или false\n    \n}\n'),

(3, 'python', 'max_profit', 'def max_profit(prices):\n    # Верните максимальную прибыль\n    pass\n'),
(3, 'js', 'maxProfit', 'function maxProfit(prices) {\n    // Верните максимальную прибыль\n    \n}\n'),

(4, 'python', 'is_valid', 'def is_valid(s):\n    # Верните True или False\n    pass\n'),
(4, 'js', 'isValid', 'function isValid(s) {\n    // Верните true или false\n    \n}\n'),

(5, 'python', 'is_anagram', 'def is_anagram(s, t):\n    # Верните True или False\n    pass\n'),
(5, 'js', 'isAnagram', 'function isAnagram(s, t) {\n    // Верните true или false\n    \n}\n'),

(6, 'python', 'binary_search', 'def binary_search(nums, target):\n    # Верните индекс target или -1\n    pass\n'),
(6, 'js', 'binarySearch', 'function binarySearch(nums, target) {\n    // Верните индекс target или -1\n    \n}\n'),

(7, 'python', 'missing_number', 'def missing_number(nums):\n    # Верните пропущенное число\n    pass\n'),
(7, 'js', 'missingNumber', 'function missingNumber(nums) {\n    // Верните пропущенное число\n    \n}\n'),

(8, 'python', 'move_zeroes', 'def move_zeroes(nums):\n    # Верните массив с нулями в конце\n    pass\n'),
(8, 'js', 'moveZeroes', 'function moveZeroes(nums) {\n    // Верните массив с нулями в конце\n    \n}\n'),

(9, 'python', 'max_subarray', 'def max_subarray(nums):\n    # Верните максимальную сумму подмассива\n    pass\n'),
(9, 'js', 'maxSubArray', 'function maxSubArray(nums) {\n    // Верните максимальную сумму подмассива\n    \n}\n'),

(10, 'python', 'group_anagrams', 'def group_anagrams(strs):\n    # Верните отсортированный список групп\n    pass\n'),
(10, 'js', 'groupAnagrams', 'function groupAnagrams(strs) {\n    // Верните отсортированный массив групп\n    \n}\n'),

(11, 'python', 'top_k_frequent', 'def top_k_frequent(nums, k):\n    # Верните k самых частых чисел по возрастанию\n    pass\n'),
(11, 'js', 'topKFrequent', 'function topKFrequent(nums, k) {\n    // Верните k самых частых чисел по возрастанию\n    \n}\n'),

(12, 'python', 'product_except_self', 'def product_except_self(nums):\n    # Верните массив произведений\n    pass\n'),
(12, 'js', 'productExceptSelf', 'function productExceptSelf(nums) {\n    // Верните массив произведений\n    \n}\n'),

(13, 'python', 'length_of_longest_substring', 'def length_of_longest_substring(s):\n    # Верните длину подстроки\n    pass\n'),
(13, 'js', 'lengthOfLongestSubstring', 'function lengthOfLongestSubstring(s) {\n    // Верните длину подстроки\n    \n}\n'),

(14, 'python', 'max_area', 'def max_area(height):\n    # Верните максимальный объём\n    pass\n'),
(14, 'js', 'maxArea', 'function maxArea(height) {\n    // Верните максимальный объём\n    \n}\n'),

(15, 'python', 'merge_intervals', 'def merge_intervals(intervals):\n    # Верните объединённые интервалы\n    pass\n'),
(15, 'js', 'mergeIntervals', 'function mergeIntervals(intervals) {\n    // Верните объединённые интервалы\n    \n}\n'),

(16, 'python', 'search_rotated', 'def search_rotated(nums, target):\n    # Верните индекс target или -1\n    pass\n'),
(16, 'js', 'searchRotated', 'function searchRotated(nums, target) {\n    // Верните индекс target или -1\n    \n}\n'),

(17, 'python', 'trap_water', 'def trap_water(height):\n    # Верните количество воды\n    pass\n'),
(17, 'js', 'trapWater', 'function trapWater(height) {\n    // Верните количество воды\n    \n}\n'),

(18, 'python', 'length_of_lis', 'def length_of_lis(nums):\n    # Верните длину LIS\n    pass\n'),
(18, 'js', 'lengthOfLIS', 'function lengthOfLIS(nums) {\n    // Верните длину LIS\n    \n}\n'),

(19, 'python', 'min_distance', 'def min_distance(word1, word2):\n    # Верните минимальное число операций\n    pass\n'),
(19, 'js', 'minDistance', 'function minDistance(word1, word2) {\n    // Верните минимальное число операций\n    \n}\n'),

(20, 'python', 'find_median', 'def find_median(nums1, nums2):\n    # Верните медиану (число)\n    pass\n'),
(20, 'js', 'findMedian', 'function findMedian(nums1, nums2) {\n    // Верните медиану (число)\n    \n}\n');


-- ==========================================
-- 3. ТЕСТ-КЕЙСЫ ДЛЯ АЛГОРИТМОВ (1..20)
-- ==========================================

INSERT INTO `coding_test_cases` (`task_id`, `input_json`, `expected_output_json`, `is_sample`, `test_order`) VALUES
(1, '[[2,7,11,15], 9]', '[0,1]', 1, 1),
(1, '[[3,2,4], 6]', '[1,2]', 1, 2),
(1, '[[3,3], 6]', '[0,1]', 0, 3),
(1, '[[-1,-2,-3,-4,-5], -8]', '[2,4]', 0, 4),

(2, '["A man, a plan, a canal: Panama"]', 'true', 1, 1),
(2, '["race a car"]', 'false', 1, 2),
(2, '[" "]', 'true', 0, 3),
(2, '["0P"]', 'false', 0, 4),

(3, '[[7,1,5,3,6,4]]', '5', 1, 1),
(3, '[[7,6,4,3,1]]', '0', 1, 2),
(3, '[[2,4,1]]', '2', 0, 3),
(3, '[[1,2]]', '1', 0, 4),

(4, '["()"]', 'true', 1, 1),
(4, '["()[]{}"]', 'true', 1, 2),
(4, '["(]"]', 'false', 0, 3),
(4, '["({[]})"]', 'true', 0, 4),
(4, '["([)]"]', 'false', 0, 5),

(5, '["anagram", "nagaram"]', 'true', 1, 1),
(5, '["rat", "car"]', 'false', 1, 2),
(5, '["listen", "silent"]', 'true', 0, 3),
(5, '["aacc", "ccac"]', 'false', 0, 4),

(6, '[[-1,0,3,5,9,12], 9]', '4', 1, 1),
(6, '[[-1,0,3,5,9,12], 2]', '-1', 1, 2),
(6, '[[5], 5]', '0', 0, 3),
(6, '[[1,3,5,7], 8]', '-1', 0, 4),

(7, '[[3,0,1]]', '2', 1, 1),
(7, '[[0,1]]', '2', 1, 2),
(7, '[[9,6,4,2,3,5,7,0,1]]', '8', 0, 3),
(7, '[[0]]', '1', 0, 4),

(8, '[[0,1,0,3,12]]', '[1,3,12,0,0]', 1, 1),
(8, '[[0]]', '[0]', 1, 2),
(8, '[[0,0,1]]', '[1,0,0]', 0, 3),
(8, '[[4,2,4,0,0,3,0,5,1,0]]', '[4,2,4,3,5,1,0,0,0,0]', 0, 4),

(9, '[[-2,1,-3,4,-1,2,1,-5,4]]', '6', 1, 1),
(9, '[[1]]', '1', 1, 2),
(9, '[[5,4,-1,7,8]]', '23', 0, 3),
(9, '[[-3,-2,-5]]', '-2', 0, 4),

(10, '[["eat","tea","tan","ate","nat","bat"]]', '[["ate","eat","tea"],["bat"],["nat","tan"]]', 1, 1),
(10, '[[""]]', '[[""]]', 1, 2),
(10, '[["a"]]', '[["a"]]', 0, 3),
(10, '[["cab","tin","pew","duh","may","ill","buy","bar","max","doc"]]', '[["bar"],["buy"],["cab"],["doc"],["duh"],["ill"],["max"],["may"],["pew"],["tin"]]', 0, 4),

(11, '[[1,1,1,2,2,3], 2]', '[1,2]', 1, 1),
(11, '[[1], 1]', '[1]', 1, 2),
(11, '[[4,1,-1,2,-1,2,3], 2]', '[-1,2]', 0, 3),
(11, '[[5,5,3,3,3,1], 1]', '[3]', 0, 4),

(12, '[[1,2,3,4]]', '[24,12,8,6]', 1, 1),
(12, '[[-1,1,0,-3,3]]', '[0,0,9,0,0]', 1, 2),
(12, '[[2,3]]', '[3,2]', 0, 3),
(12, '[[0,0]]', '[0,0]', 0, 4),

(13, '["abcabcbb"]', '3', 1, 1),
(13, '["bbbbb"]', '1', 1, 2),
(13, '["pwwkew"]', '3', 0, 3),
(13, '[""]', '0', 0, 4),

(14, '[[1,8,6,2,5,4,8,3,7]]', '49', 1, 1),
(14, '[[1,1]]', '1', 1, 2),
(14, '[[4,3,2,1,4]]', '16', 0, 3),
(14, '[[1,2,1]]', '2', 0, 4),

(15, '[[[1,3],[2,6],[8,10],[15,18]]]', '[[1,6],[8,10],[15,18]]', 1, 1),
(15, '[[[1,4],[4,5]]]', '[[1,5]]', 1, 2),
(15, '[[[1,4],[0,4]]]', '[[0,4]]', 0, 3),
(15, '[[[1,4],[2,3]]]', '[[1,4]]', 0, 4),

(16, '[[4,5,6,7,0,1,2], 0]', '4', 1, 1),
(16, '[[4,5,6,7,0,1,2], 3]', '-1', 1, 2),
(16, '[[1], 0]', '-1', 0, 3),
(16, '[[5,1,3], 3]', '2', 0, 4),

(17, '[[0,1,0,2,1,0,1,3,2,1,2,1]]', '6', 1, 1),
(17, '[[4,2,0,3,2,5]]', '9', 1, 2),
(17, '[[1,2,3]]', '0', 0, 3),
(17, '[[3,0,2,0,4]]', '7', 0, 4),

(18, '[[10,9,2,5,3,7,101,18]]', '4', 1, 1),
(18, '[[0,1,0,3,2,3]]', '4', 1, 2),
(18, '[[7,7,7,7,7]]', '1', 0, 3),
(18, '[[1,3,6,7,9,4,10,5,6]]', '6', 0, 4),

(19, '["horse", "ros"]', '3', 1, 1),
(19, '["intention", "execution"]', '5', 1, 2),
(19, '["", "abc"]', '3', 0, 3),
(19, '["kitten", "sitting"]', '3', 0, 4),

(20, '[[1,3], [2]]', '2', 1, 1),
(20, '[[1,2], [3,4]]', '2.5', 1, 2),
(20, '[[0,0], [0,0]]', '0', 0, 3),
(20, '[[], [1]]', '1', 0, 4);


-- ==========================================
-- 4. SQL-ЗАДАЧИ (21..30)
-- ==========================================

INSERT INTO `coding_tasks` (`id`, `title`, `slug`, `task_type`, `difficulty`, `category`, `description`, `examples_json`, `constraints_text`, `sql_schema`, `sql_seed`) VALUES
(21, 'Активные совершеннолетние пользователи', 'sql-active-adults', 'sql', 'Easy', 'SQL: SELECT и WHERE',
'Дана таблица `users(id, name, age, is_active)`.\n\nВыведите `id` и `name` всех активных (`is_active = 1`) пользователей, которым 18 лет или больше (`age >= 18`). Отсортируйте результат по `id` по возрастанию.',
'[{"input":"Таблица users: Иван(22, active=1), Ольга(17, active=1), Максим(25, active=0), Анна(19, active=1)","output":"id=1 Иван; id=4 Анна"}]',
'Базовый SELECT с фильтрацией и сортировкой',
'CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, age INTEGER, is_active INTEGER);',
'INSERT INTO users VALUES (1, ''Иван'', 22, 1), (2, ''Ольга'', 17, 1), (3, ''Максим'', 25, 0), (4, ''Анна'', 19, 1);'),

(22, 'Дорогие товары из электроники', 'sql-expensive-electronics', 'sql', 'Easy', 'SQL: Фильтрация и сортировка',
'Дана таблица `products(id, title, category, price)`.\n\nНайдите `title` и `price` товаров из категории `''Electronics''` с ценой от `1000` и выше. Отсортируйте по убыванию цены (`price DESC`), при равенстве — по `id ASC`.',
'[{"input":"Ноутбук (75000), Мышь (900), Стол (Furniture, 12000), Монитор (25000)","output":"Ноутбук (75000), Монитор (25000)"}]',
'Проверка условий AND и ORDER BY',
'CREATE TABLE products (id INTEGER PRIMARY KEY, title TEXT, category TEXT, price INTEGER);',
'INSERT INTO products VALUES (1, ''Ноутбук'', ''Electronics'', 75000), (2, ''Мышь'', ''Electronics'', 900), (3, ''Стол'', ''Furniture'', 12000), (4, ''Монитор'', ''Electronics'', 25000);'),

(23, 'Количество заказов каждого клиента', 'sql-orders-count', 'sql', 'Easy', 'SQL: GROUP BY',
'Дана таблица `orders(id, user_id, amount)`.\n\nПосчитайте количество заказов для каждого `user_id`. Столбец с количеством назовите `order_count`. Отсортируйте по `user_id` по возрастанию.',
'[{"input":"Заказы: user_id 1 (3 шт), user_id 2 (1 шт), user_id 3 (1 шт)","output":"user_id=1 -> 3, user_id=2 -> 1, user_id=3 -> 1"}]',
'Используйте COUNT(*) AS order_count и GROUP BY',
'CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER, amount INTEGER);',
'INSERT INTO orders VALUES (1, 1, 500), (2, 2, 1200), (3, 1, 300), (4, 3, 700), (5, 1, 150);'),

(24, 'Пользователи без заказов', 'sql-users-without-orders', 'sql', 'Easy', 'SQL: LEFT JOIN',
'Даны таблицы `users(id, name)` и `orders(id, user_id, amount)`.\n\nВыведите `id` и `name` пользователей, которые не сделали ни одного заказа. Отсортируйте по `users.id` по возрастанию.',
'[{"input":"Пользователи: Артём, Мария, Денис, Елена. Заказы есть у Артёма и Дениса.","output":"id=2 Мария; id=4 Елена"}]',
'Используйте LEFT JOIN и проверку на NULL',
'CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT); CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER, amount INTEGER);',
'INSERT INTO users VALUES (1, ''Артём''), (2, ''Мария''), (3, ''Денис''), (4, ''Елена''); INSERT INTO orders VALUES (1, 1, 1000), (2, 3, 500);'),

(25, 'Выручка по категориям товаров', 'sql-revenue-by-category', 'sql', 'Medium', 'SQL: JOIN и агрегация',
'Даны таблицы `products(id, title, category, price)` и `order_items(id, product_id, qty)`.\n\nПосчитайте общую выручку (`SUM(price * qty)`) по каждой категории. Столбец суммы назовите `total_revenue`. Выведите `category` и `total_revenue`, отсортировав по убыванию выручки.',
'[{"input":"Tech: Laptop(50000*1) + Mouse(1000*3) = 53000; Office: Chair(8000*2) = 16000","output":"Tech: 53000, Office: 16000"}]',
'JOIN + GROUP BY + ORDER BY',
'CREATE TABLE products (id INTEGER PRIMARY KEY, title TEXT, category TEXT, price INTEGER); CREATE TABLE order_items (id INTEGER PRIMARY KEY, product_id INTEGER, qty INTEGER);',
'INSERT INTO products VALUES (1, ''Laptop'', ''Tech'', 50000), (2, ''Mouse'', ''Tech'', 1000), (3, ''Chair'', ''Office'', 8000); INSERT INTO order_items VALUES (1, 1, 1), (2, 2, 3), (3, 3, 2);'),

(26, 'Вторая по величине зарплата', 'sql-second-highest-salary', 'sql', 'Medium', 'SQL: Подзапросы',
'Дана таблица `employees(id, name, salary)`.\n\nНайдите вторую по величине уникальную зарплату в компании. Назовите итоговый столбец `second_salary`.',
'[{"input":"Зарплаты: 80000, 120000, 90000, 120000","output":"second_salary = 90000"}]',
'Классический вопрос с собеседований',
'CREATE TABLE employees (id INTEGER PRIMARY KEY, name TEXT, salary INTEGER);',
'INSERT INTO employees VALUES (1, ''Алексей'', 80000), (2, ''Ирина'', 120000), (3, ''Сергей'', 90000), (4, ''Дарья'', 120000);'),

(27, 'Поиск дубликатов email', 'sql-duplicate-emails', 'sql', 'Medium', 'SQL: HAVING',
'Дана таблица `users(id, email)`.\n\nВыведите все `email`, которые встречаются в таблице более одного раза. Отсортируйте по `email` по возрастанию.',
'[{"input":"a@test.ru (2 раза), b@test.ru (2 раза), c@test.ru (1 раз)","output":"a@test.ru, b@test.ru"}]',
'Используйте GROUP BY и HAVING',
'CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT);',
'INSERT INTO users VALUES (1, ''a@test.ru''), (2, ''b@test.ru''), (3, ''a@test.ru''), (4, ''c@test.ru''), (5, ''b@test.ru'');'),

(28, 'Зарплата выше средней по отделу', 'sql-above-department-avg', 'sql', 'Medium', 'SQL: Коррелированные подзапросы',
'Дана таблица `employees(id, name, department, salary)`.\n\nВыведите `name`, `department` и `salary` сотрудников, чья зарплата строго выше средней зарплаты в их отделе. Отсортируйте по `id` по возрастанию.',
'[{"input":"IT: Иван(100k), Петр(140k) -> ср. 120k; HR: Олег(60k), Нина(80k) -> ср. 70k","output":"Петр (IT, 140000), Нина (HR, 80000)"}]',
'Подзапрос по текущему department',
'CREATE TABLE employees (id INTEGER PRIMARY KEY, name TEXT, department TEXT, salary INTEGER);',
'INSERT INTO employees VALUES (1, ''Иван'', ''IT'', 100000), (2, ''Петр'', ''IT'', 140000), (3, ''Олег'', ''HR'', 60000), (4, ''Нина'', ''HR'', 80000);'),

(29, 'Лидер по зарплате в каждом отделе', 'sql-top-earner-per-dept', 'sql', 'Hard', 'SQL: Оконные функции',
'Дана таблица `employees(id, name, department, salary)`.\n\nВыведите `department`, `name`, `salary` сотрудника с самой высокой зарплатой в каждом отделе. Отсортируйте результат по `department` по возрастанию.',
'[{"input":"Backend: Катя(150k), Дима(110k); Frontend: Саша(130k), Юля(95k)","output":"Backend Катя 150000; Frontend Саша 130000"}]',
'Удобно решить через ROW_NUMBER() OVER (PARTITION BY department ORDER BY salary DESC)',
'CREATE TABLE employees (id INTEGER PRIMARY KEY, name TEXT, department TEXT, salary INTEGER);',
'INSERT INTO employees VALUES (1, ''Катя'', ''Backend'', 150000), (2, ''Дима'', ''Backend'', 110000), (3, ''Саша'', ''Frontend'', 130000), (4, ''Юля'', ''Frontend'', 95000);'),

(30, 'Накопительный итог продаж', 'sql-running-total', 'sql', 'Hard', 'SQL: Оконные функции',
'Дана таблица `sales(id, sale_date, amount)`.\n\nВыведите `id`, `sale_date`, `amount` и накопительную сумму продаж (`running_total`) в хронологическом порядке (`sale_date ASC, id ASC`).',
'[{"input":"100 -> 250 -> 150","output":"running_total: 100, 350, 500"}]',
'Используйте SUM(amount) OVER (ORDER BY sale_date, id) AS running_total',
'CREATE TABLE sales (id INTEGER PRIMARY KEY, sale_date TEXT, amount INTEGER);',
'INSERT INTO sales VALUES (1, ''2026-05-01'', 100), (2, ''2026-05-02'', 250), (3, ''2026-05-03'', 150);');

INSERT INTO `coding_task_templates` (`task_id`, `language_code`, `function_name`, `starter_code`) VALUES
(21, 'sql', NULL, '-- Выведите id и name активных пользователей старше 18 лет\nSELECT id, name\nFROM users\n'),
(22, 'sql', NULL, '-- Выведите title и price электроники от 1000\nSELECT title, price\nFROM products\n'),
(23, 'sql', NULL, '-- Посчитайте количество заказов на каждого user_id\nSELECT user_id, COUNT(*) AS order_count\nFROM orders\n'),
(24, 'sql', NULL, '-- Найдите пользователей без заказов\nSELECT u.id, u.name\nFROM users u\n'),
(25, 'sql', NULL, '-- Посчитайте выручку по категориям\nSELECT p.category, SUM(p.price * oi.qty) AS total_revenue\nFROM order_items oi\n'),
(26, 'sql', NULL, '-- Найдите вторую по величине зарплату (second_salary)\nSELECT \n'),
(27, 'sql', NULL, '-- Выведите дубликаты email\nSELECT email\nFROM users\n'),
(28, 'sql', NULL, '-- Сотрудники с зарплатой выше средней по отделу\nSELECT name, department, salary\nFROM employees e\n'),
(29, 'sql', NULL, '-- Топ сотрудник в каждом отделе\nWITH ranked AS (\n    SELECT department, name, salary,\n           ROW_NUMBER() OVER (PARTITION BY department ORDER BY salary DESC) AS rn\n    FROM employees\n)\nSELECT department, name, salary\nFROM ranked\nWHERE rn = 1\nORDER BY department ASC;\n'),
(30, 'sql', NULL, '-- Накопительный итог продаж\nSELECT id, sale_date, amount,\n       SUM(amount) OVER (ORDER BY sale_date, id) AS running_total\nFROM sales\nORDER BY sale_date ASC, id ASC;\n');

INSERT INTO `coding_test_cases` (`task_id`, `input_json`, `expected_output_json`, `is_sample`, `test_order`) VALUES
(21, '""', '[{"id":1,"name":"Иван"},{"id":4,"name":"Анна"}]', 1, 1),
(22, '""', '[{"title":"Ноутбук","price":75000},{"title":"Монитор","price":25000}]', 1, 1),
(23, '""', '[{"user_id":1,"order_count":3},{"user_id":2,"order_count":1},{"user_id":3,"order_count":1}]', 1, 1),
(24, '""', '[{"id":2,"name":"Мария"},{"id":4,"name":"Елена"}]', 1, 1),
(25, '""', '[{"category":"Tech","total_revenue":53000},{"category":"Office","total_revenue":16000}]', 1, 1),
(26, '""', '[{"second_salary":90000}]', 1, 1),
(27, '""', '[{"email":"a@test.ru"},{"email":"b@test.ru"}]', 1, 1),
(28, '""', '[{"name":"Петр","department":"IT","salary":140000},{"name":"Нина","department":"HR","salary":80000}]', 1, 1),
(29, '""', '[{"department":"Backend","name":"Катя","salary":150000},{"department":"Frontend","name":"Саша","salary":130000}]', 1, 1),
(30, '""', '[{"id":1,"sale_date":"2026-05-01","amount":100,"running_total":100},{"id":2,"sale_date":"2026-05-02","amount":250,"running_total":350},{"id":3,"sale_date":"2026-05-03","amount":150,"running_total":500}]', 1, 1);