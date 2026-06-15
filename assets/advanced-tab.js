/**
 * AI SEO Meta Generator - Advanced Settings Tab JavaScript
 * Handles model preference selection UI
 */

jQuery(document).ready(function ($) {
  // Show/hide custom models field based on selection
  $("#ai_seo_model_preference").on("change", function () {
    if ($(this).val() === "custom") {
      $("#custom-models-row").show();
    } else {
      $("#custom-models-row").hide();
    }
  });
});
