# Pembersihan dan case folding teks.
import re
def casefolding(description):
    if isinstance(description, str):
        description = description.lower()
        description = re.sub(r'http\S+|www\S+|pic.twitter.com\S+', '', description)
        description = re.sub(r'@\w+\s*', '', description)
        description = re.sub(r'#\S+', '', description)
        description = description.strip()
        description = re.sub(r'[?|$|@#%ð¥±©"¹ï¸¦½,`~/˜™€£¤·–ˆš…‡•ž!()^&¼.¢*+ÿ‘»’†¡:â²=é³ñ”„‚ä§-—¿—-›-]', '', description)
        description = re.sub(r'[^\w\s]', '', description)
        description = re.sub(r'\d+', '', description)
    return description
