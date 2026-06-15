/**
 * AI SEO Meta Generator - Block Editor Plugin
 * Adds a sidebar panel for generating and viewing SEO meta tags
 */

import { registerPlugin } from "@wordpress/plugins";
import { PluginDocumentSettingPanel } from "@wordpress/edit-post";
import { useState, useEffect } from "@wordpress/element";
import {
  Button,
  Spinner,
  TextControl,
  TextareaControl,
  FormTokenField,
} from "@wordpress/components";
import { useSelect } from "@wordpress/data";
import { __ } from "@wordpress/i18n";

const AIMetaSEOPanel = () => {
  const [isGenerating, setIsGenerating] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState(null);
  const [successMessage, setSuccessMessage] = useState(null);
  const [metaData, setMetaData] = useState({
    title: "",
    description: "",
    keywords: [],
    updatedAt: null,
  });

  const { postId, postModified } = useSelect((select) => {
    const { getCurrentPostId, getEditedPostAttribute } = select("core/editor");
    return {
      postId: getCurrentPostId(),
      postModified: getEditedPostAttribute("modified"),
    };
  }, []);

  // Load initial meta data on mount only
  useEffect(() => {
    const loadMetaData = async () => {
      try {
        const formData = new FormData();
        formData.append("action", "ai_seo_get_meta");
        formData.append("nonce", window.aiSeoMeta.nonce);
        formData.append("post_id", postId);

        const response = await fetch(window.aiSeoMeta.ajaxUrl, {
          method: "POST",
          body: formData,
        });

        const result = await response.json();

        if (result.success && result.data) {
          setMetaData({
            title: result.data.title || "",
            description: result.data.description || "",
            keywords: result.data.keywords || [],
            updatedAt: result.data.updated_at || null,
          });
        }
      } catch (err) {
        console.error("Failed to load meta data:", err);
      }
    };

    if (postId) {
      loadMetaData();
    }
  }, [postId]);

  // Check if AI is supported
  const isSupported = window.aiSeoMeta?.isSupported;

  // Save meta data via AJAX
  const saveMeta = async (field, value) => {
    try {
      const formData = new FormData();
      formData.append("action", "ai_seo_save_meta");
      formData.append("nonce", window.aiSeoMeta.nonce);
      formData.append("post_id", postId);
      formData.append("field", field);
      formData.append(
        "value",
        field === "keywords" ? JSON.stringify(value) : value,
      );

      await fetch(window.aiSeoMeta.ajaxUrl, {
        method: "POST",
        body: formData,
      });
    } catch (err) {
      console.error("Failed to save meta:", err);
    }
  };

  // Check if content has changed since last SEO update
  const hasContentChanged = () => {
    if (!metaData.updatedAt || !postModified) {
      return false;
    }

    const modifiedTime = new Date(postModified).getTime() / 1000;
    return modifiedTime > metaData.updatedAt;
  };

  // Generate SEO meta
  const handleGenerate = async () => {
    setIsGenerating(true);
    setError(null);
    setSuccessMessage(null);

    try {
      const formData = new FormData();
      formData.append("action", "ai_seo_generate_meta");
      formData.append("nonce", window.aiSeoMeta.nonce);
      formData.append("post_id", postId);

      const response = await fetch(window.aiSeoMeta.ajaxUrl, {
        method: "POST",
        body: formData,
      });

      const result = await response.json();

      if (!result.success) {
        throw new Error(result.data?.message || "Failed to generate SEO meta");
      }

      // Update meta data in UI immediately
      setMetaData({
        title: result.data.meta_title,
        description: result.data.meta_description,
        keywords: result.data.keywords || [],
        updatedAt: result.data.updated_at,
      });

      // Show success message
      setSuccessMessage("SEO meta generated successfully!");

      // Clear success message after 3 seconds
      setTimeout(() => {
        setSuccessMessage(null);
      }, 3000);
    } catch (err) {
      setError(err.message);
    } finally {
      setIsGenerating(false);
    }
  };

  // Calculate character count status
  const getCharCountStatus = (length, min, max) => {
    if (length >= min && length <= max) return "good";
    if (length >= min - 10 && length <= max + 20) return "warning";
    return "error";
  };

  const titleLength = metaData.title.length;
  const descLength = metaData.description.length;

  return (
    <div className="ai-seo-meta-panel">
      {/* AI Warning if not supported */}
      {!isSupported && (
        <div
          className="ai-seo-notice"
          style={{
            padding: "12px",
            background: "#fff3cd",
            border: "1px solid #ffc107",
            borderRadius: "4px",
            marginBottom: "16px",
            fontSize: "12px",
          }}
        >
          <strong>AI Not Configured:</strong> You can still edit SEO meta
          manually. To use AI generation,{" "}
          <a href="/wp-admin/options-general.php?page=connectors">
            configure an AI provider
          </a>
          .
        </div>
      )}

      {/* Status indicator */}
      {metaData.title && metaData.updatedAt && (
        <div
          className={`ai-seo-status ${
            hasContentChanged() ? "status-blue" : "status-green"
          }`}
        >
          <span className="ai-seo-status-text">
            {hasContentChanged()
              ? "Content changed since last SEO update"
              : "SEO meta is up to date"}
          </span>
        </div>
      )}

      {/* Generate button */}
      {isSupported && (
        <div className="ai-seo-meta-section">
          <Button
            variant="primary"
            onClick={handleGenerate}
            disabled={isGenerating}
            className="ai-seo-generate-button"
            style={{ textAlign: "center", display: "inline-block" }}
          >
            {isGenerating ? (
              <>
                <Spinner />
                Generating SEO Meta...
              </>
            ) : metaData.title ? (
              "Regenerate with AI"
            ) : (
              "Generate with AI"
            )}
          </Button>

          {successMessage && (
            <div
              className="ai-seo-success"
              style={{
                marginTop: "10px",
                padding: "8px 12px",
                background: "#d4edda",
                color: "#155724",
                border: "1px solid #c3e6cb",
                borderRadius: "4px",
              }}
            >
              {successMessage}
            </div>
          )}

          {error && (
            <div className="ai-seo-error">
              <strong>Error:</strong> {error}
            </div>
          )}
        </div>
      )}

      {/* Meta Title */}
      <div className="ai-seo-meta-section">
        <TextControl
          label="Meta Title"
          value={metaData.title}
          onChange={(value) => {
            setMetaData({ ...metaData, title: value });
            saveMeta("title", value);
          }}
          help={
            <span
              className={`char-count ${getCharCountStatus(
                titleLength,
                50,
                60,
              )}`}
            >
              {titleLength} characters (optimal: 50-60)
            </span>
          }
          placeholder="Enter SEO meta title..."
        />
      </div>

      {/* Meta Description */}
      <div className="ai-seo-meta-section">
        <TextareaControl
          label="Meta Description"
          value={metaData.description}
          onChange={(value) => {
            setMetaData({ ...metaData, description: value });
            saveMeta("description", value);
          }}
          help={
            <span
              className={`char-count ${getCharCountStatus(
                descLength,
                150,
                160,
              )}`}
            >
              {descLength} characters (optimal: 150-160)
            </span>
          }
          rows={4}
          placeholder="Enter SEO meta description..."
        />
      </div>

      {/* Keywords */}
      <div className="ai-seo-meta-section">
        <FormTokenField
          label="Keywords"
          value={metaData.keywords}
          onChange={(tokens) => {
            setMetaData({ ...metaData, keywords: tokens });
            saveMeta("keywords", tokens);
          }}
          placeholder="Add keywords..."
          help="Type a keyword and press Enter. Optimal: 3-5 keywords."
        />
      </div>

      {/* Help text when empty */}
      {!metaData.title && !metaData.description && !isGenerating && (
        <div className="ai-seo-meta-section">
          <p style={{ fontSize: "13px", color: "#757575", margin: 0 }}>
            {isSupported
              ? "Generate SEO meta with AI or enter manually above."
              : "Enter your SEO meta tags manually in the fields above."}
          </p>
        </div>
      )}
    </div>
  );
};

registerPlugin("ai-seo-meta-generator", {
  render: () => (
    <PluginDocumentSettingPanel
      name="ai-seo-meta"
      title="AI SEO Meta"
      icon="search"
    >
      <AIMetaSEOPanel />
    </PluginDocumentSettingPanel>
  ),
});
