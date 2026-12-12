<?php

/*
| Amharic validation messages for the rules students and parents meet most.
| Rules not listed here fall back to English (lang/en/validation.php).
*/
return [
    'accepted' => ':attribute መቀበል አለበት።',
    'array' => ':attribute ዝርዝር መሆን አለበት።',
    'boolean' => ':attribute አዎ ወይም አይደለም መሆን አለበት።',
    'confirmed' => 'የ:attribute ማረጋገጫው አይዛመድም።',
    'date' => ':attribute ትክክለኛ ቀን መሆን አለበት።',
    'email' => ':attribute ትክክለኛ የኢሜይል አድራሻ መሆን አለበት።',
    'enum' => 'የተመረጠው :attribute ልክ አይደለም።',
    'exists' => 'የተመረጠው :attribute ልክ አይደለም።',
    'file' => ':attribute ፋይል መሆን አለበት።',
    'in' => 'የተመረጠው :attribute ልክ አይደለም።',
    'integer' => ':attribute ሙሉ ቁጥር መሆን አለበት።',
    'max' => [
        'array' => ':attribute ከ:max በላይ ንጥሎች ሊኖሩት አይገባም።',
        'file' => ':attribute ከ:max ኪሎባይት መብለጥ የለበትም።',
        'numeric' => ':attribute ከ:max መብለጥ የለበትም።',
        'string' => ':attribute ከ:max ፊደላት መብለጥ የለበትም።',
    ],
    'mimes' => ':attribute ከእነዚህ የፋይል ዓይነቶች አንዱ መሆን አለበት፦ :values።',
    'min' => [
        'array' => ':attribute ቢያንስ :min ንጥሎች ሊኖሩት ይገባል።',
        'file' => ':attribute ቢያንስ :min ኪሎባይት መሆን አለበት።',
        'numeric' => ':attribute ቢያንስ :min መሆን አለበት።',
        'string' => ':attribute ቢያንስ :min ፊደላት መሆን አለበት።',
    ],
    'numeric' => ':attribute ቁጥር መሆን አለበት።',
    'password' => [
        'letters' => ':attribute ቢያንስ አንድ ፊደል ሊኖረው ይገባል።',
        'mixed' => ':attribute ቢያንስ አንድ ትልቅና አንድ ትንሽ ፊደል ሊኖረው ይገባል።',
        'numbers' => ':attribute ቢያንስ አንድ ቁጥር ሊኖረው ይገባል።',
        'symbols' => ':attribute ቢያንስ አንድ ምልክት ሊኖረው ይገባል።',
        'uncompromised' => 'ይህ :attribute በመረጃ ፍንጣቂ ውስጥ ታይቷል። እባክዎ ሌላ ይምረጡ።',
    ],
    'required' => ':attribute ያስፈልጋል።',
    'required_if' => ':attribute ያስፈልጋል።',
    'string' => ':attribute ጽሑፍ መሆን አለበት።',
    'unique' => 'ይህ :attribute አስቀድሞ ተይዟል።',
    'url' => ':attribute ትክክለኛ የድር አድራሻ መሆን አለበት።',

    'attributes' => [
        'email' => 'ኢሜይል',
        'password' => 'የይለፍ ቃል',
        'device_name' => 'የመሣሪያ ስም',
        'text_response' => 'መልስ',
        'files' => 'ፋይሎች',
        'files.*' => 'ፋይል',
        'answers' => 'መልሶች',
        'reason' => 'ምክንያት',
        'details' => 'ዝርዝር',
        'locale' => 'ቋንቋ',
        'position' => 'ቦታ',
    ],
];
