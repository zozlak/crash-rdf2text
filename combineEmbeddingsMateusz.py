import json
import numpy as np
import sys
from pathlib import Path

outbase = sys.argv[1].replace('.json', '')

with Path(sys.argv[1]).open('r') as f:
    d = json.load(f)
print("Data read")

with Path(f"{outbase}_sources.json").open('w') as f:
    json.dump(list(d.keys()), f)

l_emb = len(next(iter(d.values()))['embedding'])
embeddings = np.zeros((len(d), l_emb), np.float32)
print(f"Shape: {embeddings.shape}")
for n, data in enumerate(d.values()):
    embeddings[n, :] = data['embedding']
np.save(f"{outbase}_embeddings.npy", embeddings)

print(f"{outbase}_embeddings.npy and {outbase}_sources.json written with shape {embeddings.shape}")
