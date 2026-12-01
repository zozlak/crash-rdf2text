# CRASH rdf2text

Scripts for transforming RDF triples into continuous text for the CRASH hackathon 2026.

## How to run?

- Clone this repository.
- Download the sample data:

  ```bash
  curl https://arche.acdh.oeaw.ac.at/crash/arche_mylius.nt > mylius.nt
  curl https://arche.acdh.oeaw.ac.at/crash/arche_etmira.nt > etmira.nt
  ```

- Continue with the instructions for your preferred programming language.

### PHP

- Install [Composer](https://getcomposer.org/).
- Install the dependencies:

  ```bash
  composer update
  ```

- Run the transformation:

  ```bash
  php -f rdf2text.php mylius.nt mylius.txt
  php -f rdf2text.php etmira.nt etmira.txt
  ```

### Python

- Install [uv](https://docs.astral.sh/uv/).
- Install the project dependencies:

  ```bash
  uv sync
  ```

  This installs the dependencies listed in `pyproject.toml` and `uv.lock`.

- Run the transformation:

  ```bash
  uv run rdf2text.py mylius.nt mylius.txt mylius.json
  uv run rdf2text.py etmira.nt etmira.txt etmira.json
  ```

### CRASH workflow

### Download per-collection n-triples files

```bash
mkdir data && cd data
wget --no-parent -r https://arche.acdh.oeaw.ac.at/crash/
for i in `ls *zst` ; do zst -d $i && rm $i ; done
```

### Generate embeddings for top collections and questions

Set your DHInfra API key as an environment variable:

```bash
export DHINFRA_API_KEY="your-api-key"
```

```bash
for i in `ls -1S data/arche* | tac` ; do echo "### $i"; ./rdf2text.php $i txt_topcol_v3; done
php -f getEmbeddings.php 'txt_topcol_v3/*' qwen3-embedding-8b
python3 combineEmbeddingsMateusz.py emb_txt_topcol_v3_qwen3-embedding-8b.json
php -f processQuestions.php questions.csv qwen3-embedding-8b
```

### Evaluation and visualisation

The evaluation scripts compare retrieved RDF collections with the expected collections for each question.

Required input files:
- `<prefix>_embeddings.npy` – collection embedding vectors.
- `<prefix>_sources.json` – corresponding collection names.
- `questions.json` – questions, embeddings and expected collection IDs (`ids`).

Run the evaluation:

```bash
uv run python evaluation.py <prefix> questions.json
```

Run the evaluation with visualisation:

```bash
uv run python evaluation_visualisation.py <prefix> questions.json
```

The visualisation script generates `question_match_ratios.png`, a stacked horizontal bar chart showing the percentage of good matches (retrieved collections that are expected) and bad matches (retrieved collections that are not expected) for each question.
