DELETE FROM `coding_task_templates` WHERE `language_code` IN ('cpp', 'csharp');

INSERT INTO `coding_task_templates` (`task_id`, `language_code`, `function_name`, `starter_code`) VALUES
(1, 'cpp', 'twoSum', 'class Solution {
public:
    vector<int> twoSum(vector<int>& nums, int target) {
        
    }
};'),
(1, 'csharp', 'TwoSum', 'public class Solution {
    public int[] TwoSum(int[] nums, int target) {
        
    }
}'),

(2, 'cpp', 'isPalindrome', 'class Solution {
public:
    bool isPalindrome(string s) {
        
    }
};'),
(2, 'csharp', 'IsPalindrome', 'public class Solution {
    public bool IsPalindrome(string s) {
        
    }
}'),

(3, 'cpp', 'maxProfit', 'class Solution {
public:
    int maxProfit(vector<int>& prices) {
        
    }
};'),
(3, 'csharp', 'MaxProfit', 'public class Solution {
    public int MaxProfit(int[] prices) {
        
    }
}'),

(4, 'cpp', 'isValid', 'class Solution {
public:
    bool isValid(string s) {
        
    }
};'),
(4, 'csharp', 'IsValid', 'public class Solution {
    public bool IsValid(string s) {
        
    }
}'),

(5, 'cpp', 'isAnagram', 'class Solution {
public:
    bool isAnagram(string s, string t) {
        
    }
};'),
(5, 'csharp', 'IsAnagram', 'public class Solution {
    public bool IsAnagram(string s, string t) {
        
    }
}'),

(6, 'cpp', 'binarySearch', 'class Solution {
public:
    int binarySearch(vector<int>& nums, int target) {
        
    }
};'),
(6, 'csharp', 'BinarySearch', 'public class Solution {
    public int BinarySearch(int[] nums, int target) {
        
    }
}'),

(7, 'cpp', 'missingNumber', 'class Solution {
public:
    int missingNumber(vector<int>& nums) {
        
    }
};'),
(7, 'csharp', 'MissingNumber', 'public class Solution {
    public int MissingNumber(int[] nums) {
        
    }
}'),

(8, 'cpp', 'moveZeroes', 'class Solution {
public:
    vector<int> moveZeroes(vector<int>& nums) {
        
    }
};'),
(8, 'csharp', 'MoveZeroes', 'public class Solution {
    public int[] MoveZeroes(int[] nums) {
        
    }
}'),

(9, 'cpp', 'maxSubArray', 'class Solution {
public:
    int maxSubArray(vector<int>& nums) {
        
    }
};'),
(9, 'csharp', 'MaxSubArray', 'public class Solution {
    public int MaxSubArray(int[] nums) {
        
    }
}'),

(10, 'cpp', 'groupAnagrams', 'class Solution {
public:
    vector<vector<string>> groupAnagrams(vector<string>& strs) {
        
    }
};'),
(10, 'csharp', 'GroupAnagrams', 'public class Solution {
    public List<List<string>> GroupAnagrams(string[] strs) {
        
    }
}'),

(11, 'cpp', 'topKFrequent', 'class Solution {
public:
    vector<int> topKFrequent(vector<int>& nums, int k) {
        
    }
};'),
(11, 'csharp', 'TopKFrequent', 'public class Solution {
    public int[] TopKFrequent(int[] nums, int k) {
        
    }
}'),

(12, 'cpp', 'productExceptSelf', 'class Solution {
public:
    vector<int> productExceptSelf(vector<int>& nums) {
        
    }
};'),
(12, 'csharp', 'ProductExceptSelf', 'public class Solution {
    public int[] ProductExceptSelf(int[] nums) {
        
    }
}'),

(13, 'cpp', 'lengthOfLongestSubstring', 'class Solution {
public:
    int lengthOfLongestSubstring(string s) {
        
    }
};'),
(13, 'csharp', 'LengthOfLongestSubstring', 'public class Solution {
    public int LengthOfLongestSubstring(string s) {
        
    }
}'),

(14, 'cpp', 'maxArea', 'class Solution {
public:
    int maxArea(vector<int>& height) {
        
    }
};'),
(14, 'csharp', 'MaxArea', 'public class Solution {
    public int MaxArea(int[] height) {
        
    }
}'),

(15, 'cpp', 'mergeIntervals', 'class Solution {
public:
    vector<vector<int>> mergeIntervals(vector<vector<int>>& intervals) {
        
    }
};'),
(15, 'csharp', 'MergeIntervals', 'public class Solution {
    public int[][] MergeIntervals(int[][] intervals) {
        
    }
}'),

(16, 'cpp', 'searchRotated', 'class Solution {
public:
    int searchRotated(vector<int>& nums, int target) {
        
    }
};'),
(16, 'csharp', 'SearchRotated', 'public class Solution {
    public int SearchRotated(int[] nums, int target) {
        
    }
}'),

(17, 'cpp', 'trapWater', 'class Solution {
public:
    int trapWater(vector<int>& height) {
        
    }
};'),
(17, 'csharp', 'TrapWater', 'public class Solution {
    public int TrapWater(int[] height) {
        
    }
}'),

(18, 'cpp', 'lengthOfLIS', 'class Solution {
public:
    int lengthOfLIS(vector<int>& nums) {
        
    }
};'),
(18, 'csharp', 'LengthOfLIS', 'public class Solution {
    public int LengthOfLIS(int[] nums) {
        
    }
}'),

(19, 'cpp', 'minDistance', 'class Solution {
public:
    int minDistance(string word1, string word2) {
        
    }
};'),
(19, 'csharp', 'MinDistance', 'public class Solution {
    public int MinDistance(string word1, string word2) {
        
    }
}'),

(20, 'cpp', 'findMedian', 'class Solution {
public:
    double findMedian(vector<int>& nums1, vector<int>& nums2) {
        
    }
};'),
(20, 'csharp', 'FindMedian', 'public class Solution {
    public double FindMedian(int[] nums1, int[] nums2) {
        
    }
}');