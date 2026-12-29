package ma.aui.cs;

import jakarta.json.Json;
import jakarta.json.JsonArray;
import jakarta.json.JsonObject;
import jakarta.json.JsonReader;
import jakarta.ws.rs.Consumes;
import jakarta.ws.rs.POST;
import jakarta.ws.rs.Path;
import jakarta.ws.rs.Produces;
import jakarta.ws.rs.core.MediaType;
import jakarta.ws.rs.core.Response;
import java.io.StringReader;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.Map;

@Path("/translate")
public class TranslateResource {

    private static final String OPENAI_URL = "https://api.openai.com/v1/chat/completions";

    @POST
    @Consumes(MediaType.APPLICATION_JSON)
    @Produces(MediaType.APPLICATION_JSON)
    public Response translate(Map<String, String> req) {
        String text = (req != null) ? req.get("text") : null;
        if (text == null || text.isBlank()) {
            return Response.status(Response.Status.BAD_REQUEST)
                    .entity(Map.of("error", "No text provided"))
                    .build();
        }

        String apiKey = System.getenv("OPENAI_API_KEY");
        if (apiKey == null || apiKey.isBlank()) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(Map.of("error", "OPENAI_API_KEY is not configured on the server"))
                    .build();
        }

        String prompt = "You are an expert in Moroccan Darija. Translate the following English text into natural Moroccan Darija written in Arabic script, exactly as a Moroccan would say it in real life. Return only the translation, nothing else:\n" + text;

        JsonObject message = Json.createObjectBuilder()
                .add("role", "user")
                .add("content", prompt)
                .build();

        JsonObject body = Json.createObjectBuilder()
                .add("model", "gpt-4o-mini")
                .add("messages", Json.createArrayBuilder().add(message))
                .build();

        try {
            HttpClient client = HttpClient.newHttpClient();
            HttpRequest request = HttpRequest.newBuilder()
                    .uri(URI.create(OPENAI_URL))
                    .header("Content-Type", "application/json")
                    .header("Authorization", "Bearer " + apiKey.trim())
                    .POST(HttpRequest.BodyPublishers.ofString(body.toString()))
                    .build();

            HttpResponse<String> response = client.send(request, HttpResponse.BodyHandlers.ofString());

            if (response.statusCode() < 200 || response.statusCode() >= 300) {
                return Response.status(Response.Status.BAD_GATEWAY)
                        .entity(Map.of("error", "Translation provider request failed"))
                        .build();
            }

            try (JsonReader reader = Json.createReader(new StringReader(response.body()))) {
                JsonObject json = reader.readObject();
                JsonArray choices = json.getJsonArray("choices");
                if (choices == null || choices.isEmpty()) {
                    return Response.status(Response.Status.BAD_GATEWAY)
                            .entity(Map.of("error", "Translation provider returned an empty response"))
                            .build();
                }

                String translation = choices
                        .getJsonObject(0)
                        .getJsonObject("message")
                        .getString("content", "")
                        .trim();

                return Response.ok(Map.of("translation", translation)).build();
            }
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(Map.of("error", "Translation request was interrupted"))
                    .build();
        } catch (Exception e) {
            return Response.status(Response.Status.INTERNAL_SERVER_ERROR)
                    .entity(Map.of("error", "Translation request failed"))
                    .build();
        }
    }
}
