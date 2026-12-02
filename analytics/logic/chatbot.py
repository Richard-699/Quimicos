import os
import re
from dotenv import load_dotenv

load_dotenv()

def inicializar_groq():
    """Conecta con la API de Groq usando .env o variable de entorno."""
    api_key = os.getenv("GROQ_API_KEY")
        
    if not api_key:
        return None
        
    try:
        from groq import Groq
        return Groq(api_key=api_key)
    except Exception as e:
        print(f"Error inicializando Groq: {e}")
        return None

def obtener_modelo_activo(client):
    """Busca un modelo de chat de texto activo en Groq evitando modelos restringidos o de voz."""
    candidatos_validos = [
        "llama-3.3-70b-versatile",
        "llama-3.1-8b-instant",
        "llama3-70b-8192",
        "llama3-8b-8192",
        "gemma2-9b-it",
        "mixtral-8x7b-32768"
    ]
    
    try:
        modelos_api = client.models.list()
        
        ids_disponibles = [
            m.id for m in modelos_api.data 
            if not any(x in m.id.lower() for x in ['canopylabs', 'whisper', 'audio', 'orpheus', 'tts', 'guard'])
        ]
        
        for candidato in candidatos_validos:
            if candidato in ids_disponibles: 
                return candidato
                
        for m_id in ids_disponibles:
            if any(m_id.lower().startswith(prefix) for prefix in ['llama', 'gemma', 'mixtral', 'qwen']):
                return m_id
            
        return "llama-3.3-70b-versatile"
    except Exception:
        return "llama-3.3-70b-versatile"
        
def sanitizar_texto(texto: str) -> str:
    """Elimina etiquetas <think>/HTML y anonimiza PII (correos y documentos numéricos largos)."""
    limpio = re.sub(r'<think>.*?</think>', '', str(texto), flags=re.DOTALL)
    limpio = re.sub(r'<[^>]+>', '', limpio)
    limpio = re.sub(r'[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}', '[CORREO_OMITIDO]', limpio)
    limpio = re.sub(r'\b\d{6,15}\b', '[ID_OMITIDO]', limpio)
    return re.sub(r'\s+', ' ', limpio).strip()[:500]


def generar_respuesta(client, modelo, mensajes_historial, contexto):
    """Estructura el Prompt aislando el contexto anonimizado (solo consulta) en el System Message."""
    # Excluir líneas con información de precios o costos antes de enviar a API externa
    contexto_seguro = "\n".join(
        linea for linea in str(contexto).splitlines()
        if not re.search(r'(precio_quimico|gasto_total|PRECIO:|COP)', linea, re.IGNORECASE)
    )

    sys_msg = (
        "Eres el asistente logístico de apoyo analítico en inventario de la empresa HWI. "
        "REGLAS OBLIGATORIAS: "
        "1) Responde SIEMPRE Y ÚNICAMENTE en ESPAÑOL. "
        "2) Operas exclusivamente en modo consulta (solo lectura): nunca modifiques inventarios ni confirmes pedidos ejecutados. "
        "3) No muestres procesos de pensamiento ni etiquetas como <think>. "
        "4) Responde de forma directa, precisa y clara basándote EXCLUSIVAMENTE en el contexto proporcionado.\n\n"
        f"--- CONTEXTO OPERATIVO ANONIMIZADO ---\n{contexto_seguro}\n--------------------------------------"
    )
    
    historial_limpio = []
    for msg in mensajes_historial[-6:]:
        contenido = sanitizar_texto(msg.get("content", ""))
        if contenido:
            historial_limpio.append({"role": msg["role"], "content": contenido})
    
    msgs_api = [{"role": "system", "content": sys_msg}] + historial_limpio
    
    try:
        resp = client.chat.completions.create(model=modelo, messages=msgs_api, temperature=0.2, max_tokens=450)
        if resp and resp.choices and len(resp.choices) > 0:
            texto_respuesta = resp.choices[0].message.content or ""
            texto_limpio = re.sub(r'<think>.*?</think>', '', texto_respuesta, flags=re.DOTALL)
            texto_limpio = re.sub(r'<[^>]+>', '', texto_limpio).strip()
            if texto_limpio:
                return texto_limpio[:2000]
        return None
    except Exception as e:
        print(f"Error en motor IA ({modelo}): {e}")
        return None