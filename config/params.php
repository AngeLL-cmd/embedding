<?php

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',

    // Hugging Face: crea config/params-local.php (no se sube a git) con tu token real.
    'huggingFaceApiToken' => '',
    // Misma familia que AllMiniLmL6V2 en Java (384 dimensiones)
    'huggingFaceModel' => 'sentence-transformers/all-MiniLM-L6-v2',
    // Base del router (feature-extraction se arma en HuggingFaceEmbedding)
    'huggingFaceInferenceRouter' => 'https://router.huggingface.co/hf-inference',
    // Opcional: URL fija del endpoint de embeddings (vacío = router + modelo + /pipeline/feature-extraction)
    'huggingFaceEmbeddingUrl' => '',
    // Pausa entre llamadas en lote (ms) para no saturar la API
    'huggingFaceRequestDelayMs' => 500,
    // Paginación del listado web en búsqueda semántica
    'semanticSearchPageSize' => 20,
];
