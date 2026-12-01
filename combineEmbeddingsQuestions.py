import json
import numpy as np
import sys
from pathlib import Path

# Usage python3 combineEmbeddingsQuestions.py embedings.json sourceTxtDir

questions = []
with Path(sys.argv[1]).open('r') as f:
    d = json.load(f)
    for k, v in d.items():
        with (Path(sys.argv[2]) / k).open('r') as f:
            question = f.read()
            questions.append({'question': question, 'embedding': v['embedding']})
outpath = Path(f"{sys.argv[2]}.json")
with outpath.open('w') as f:
    json.dump(questions, f)
print(f"{outpath} written with shape {len(v['embedding'])}")
