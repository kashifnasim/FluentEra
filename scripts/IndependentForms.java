import com.fasterxml.jackson.databind.ObjectMapper;
import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.Map;
import org.languagetool.JLanguageTool;
import org.languagetool.Languages;

/** Optional offline research adapter for LanguageTool 6.8. Only synthetic study rows are supplied. */
class IndependentForms {
    public static void main(String[] args) throws Exception {
        var checker = new JLanguageTool(Languages.getLanguageForShortCode("en-US"));
        var json = new ObjectMapper();
        try (var reader = new BufferedReader(new InputStreamReader(System.in, StandardCharsets.UTF_8))) {
            String line;
            while ((line = reader.readLine()) != null) {
                var input = json.readTree(line);
                String source = input.get("text").asText();
                var matches = new ArrayList<>();
                for (var match : checker.check(source)) {
                    var suggestions = new ArrayList<String>();
                    for (String replacement : match.getSuggestedReplacements().stream().limit(5).toList()) {
                        suggestions.add(source.substring(0, match.getFromPos()) + replacement
                                + source.substring(match.getToPos()));
                    }
                    matches.add(Map.of("rule", match.getRule().getId(),
                            "category", match.getRule().getCategory().getId().toString(),
                            "suggestions", suggestions));
                }
                System.out.println(json.writeValueAsString(Map.of("id", input.get("id").asText(), "matches", matches)));
            }
        }
    }
}
