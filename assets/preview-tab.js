/**
 * AI SEO Meta Generator - Preview Tab JavaScript
 * Handles JSON-LD modal functionality
 */

jQuery(document).ready(function ($) {
  // View JSON-LD
  $(".view-json-ld").on("click", function () {
    // Use attr() instead of data() to avoid jQuery's automatic parsing
    var jsonData = $(this).attr("data-json-ld");

    try {
      var parsed = JSON.parse(jsonData);
      var formatted = JSON.stringify(parsed, null, 2);
      $("#json-ld-content").text(formatted);
      $("#json-ld-modal").fadeIn();
    } catch (e) {
      console.error("Parse error:", e);
      console.error("Failed data:", jsonData);
      alert("Error parsing JSON-LD data: " + e.message);
    }
  });

  // Close modal
  $("#close-json-ld-modal, #json-ld-modal").on("click", function (e) {
    if (e.target === this) {
      $("#json-ld-modal").fadeOut();
    }
  });
});
