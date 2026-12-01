import json
import numpy as np
import sys
from pathlib import Path

n_emb = 0
for i in Path(sys.argv[1]).glob('*json'):
    with Path(i).open('r') as f:
        d = json.load(f)
        n_emb += len(d['records'])
        l_emb = len(next(iter(d['records'].values()))['vector'])

topcols = []
embeddings = np.zeros((n_emb, l_emb), np.float32)
n = 0
for i in Path(sys.argv[1]).glob('*json'):
    with Path(i).open('r') as f:
        d = json.load(f)
        n_emb += len(d['records'])

        src = Path(d['identity']['source']).name
        for i in d['records'].values():
            topcols.append(src)
            embeddings[n, :] = i['vector']
            n += 1
np.save(f"{sys.argv[1]}.npy", embeddings)
with Path(f"{sys.argv[1]}.json").open('w') as f:
    json.dump(topcols, f)

print(f"{sys.argv[1]}.npy and {sys.argv[1]}.json written with shape {embeddings.shape}")
