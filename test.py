from google import genai

client = genai.Client(api_key="AIzaSyDf8jm3RS8eygj51AKZvdP8sabCfhLEXOM")

response = client.models.generate_content(
    model="gemini-2.5-flash",
    contents="Hii"
)

print(response.text)
