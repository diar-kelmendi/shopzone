<?php
// Copy this file to ai_config.php and fill in your own key.
// Settings for the AI shop assistant (NVIDIA NIM). The key stays on the server.
// NVIDIA's free trial API is for testing only: keep AI_ENABLED false on a public website.

const AI_ENABLED = false; // true shows the chat button on the shop pages
const NIM_API_KEY = 'PASTE_YOUR_KEY_HERE'; // from build.nvidia.com
const NIM_BASE_URL = 'https://integrate.api.nvidia.com/v1';
const NIM_MODEL = 'nvidia/nemotron-3.5-lightning-30b-a3b';
