
FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1
ENV NLTK_DATA=/usr/local/share/nltk_data

WORKDIR /app

COPY requirements-lock.txt .

RUN python -m pip install --no-cache-dir \
    -r requirements-lock.txt

RUN python -m nltk.downloader \
    -d /usr/local/share/nltk_data stopwords

COPY . .

EXPOSE 8000

CMD ["python", "-m", "uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8000"]
