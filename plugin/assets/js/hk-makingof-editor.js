import HolzPlayer from "./modules/makingofplayer.js";
import { PlaybuttonGenerator } from "./modules/playbutton-generator.js";

const elements = [
    ...document.querySelectorAll('script[id^="wp-script-module-data-"]'),
  ],
  dataElement = document.getElementById(
    "wp-script-module-data-hk-makingof-player",
  );
var hkMakingOf = {};

if (dataElement instanceof HTMLScriptElement) {
  try {
    hkMakingOf = JSON.parse(dataElement.textContent);
  } catch (error) {
    console.error("hkMakingOf: JSON konnte nicht gelesen werden", error);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const previewContainer = document.getElementById("hk-making-of-preview"),
    providerSelect = document.getElementById("hk_making_of_provider"),
    providerlogoImg = document.getElementById("hk-provider-logo"),
    videoUrlInput = document.getElementById("hk_making_of_url"),
    videofileInput = document.getElementById("hk_making_of_file"),
    thumbnailfileInput = document.getElementById(
      "hk_making_of_thumbnailfileInput",
    ),
    thumbnailpreviewDiv = document.getElementById("hk-thumbnail-preview"),
    playerpreviewDiv = document.getElementById("hk-preview-player"),
    placeholderP = document.getElementById("hk-preview-placeholder");

  // Playbutton-Editor initialisieren
  const playbuttonContainer = document.getElementById("playbutton-preview");
console.log("hkMakingOf:", hkMakingOf);
console.log("Playbutton-Optionen:", {
    ajaxUrl: hkMakingOf.ajaxUrl,
    nonce: hkMakingOf.nonce,
    settings: hkMakingOf.svgplaybutton
});
  if (playbuttonContainer) {
    console.log("Initialisiere Playbutton-Editor");

    new PlaybuttonGenerator({
      editor: true,
      container: playbuttonContainer,
      settings: hkMakingOf.svgplaybutton,
      ajaxUrl: hkMakingOf.ajaxUrl,
      nonce: hkMakingOf.nonce,
    });
  }

  // Videobearbeitung nur starten, wenn die nötigen Elemente existieren
  if (!providerSelect || !providerlogoImg || !playerpreviewDiv) return;
  const logoSVGs = {
    youtube: "youtube.svg",
    rumble: "rumble.svg",
    odysee: "odysee.svg",
  };

  let videoObjectUrl = null;
  let thumbnailfileInputObjectUrl = null;

  // --------------------------------------------------
  // Provider umschalten
  // --------------------------------------------------

  function updateProvider(clearUrl = false) {
    const value = providerSelect.value;

    if (clearUrl) {
      if (videoUrlInput) videoUrlInput.value = "";
      clearPreview();
    }

    if (logoSVGs[value]) {
      providerlogoImg.src = hkMakingOf.logoUrl + logoSVGs[value];
      providerlogoImg.style.display = "";
    } else {
      providerlogoImg.removeAttribute("src");
      providerlogoImg.style.display = "none";
    }

    document.querySelectorAll(".hk-provider-url").forEach((element) => {
      element.style.display = value !== "self" ? "table-row" : "none";
    });

    document.querySelectorAll(".hk-provider-self").forEach((element) => {
      element.style.display = value === "self" ? "table-row" : "none";
    });

    updateThumbnailRequirement();
    updatePreview();
  }

  // --------------------------------------------------
  // Thumbnail
  // --------------------------------------------------

  function updateThumbnailRequirement() {
    if (!thumbnailfileInput) return;

    const isSelf = providerSelect.value === "self";
    const hasThumbnail = thumbnailfileInput.dataset.hasThumbnail === "1";

    thumbnailfileInput.required = isSelf && !hasThumbnail;
  }

  // --------------------------------------------------
  // Videovorschau
  // --------------------------------------------------

  function clearPreview(message = "Hier erscheint die Videovorschau.") {
    if (videoObjectUrl) {
      URL.revokeObjectURL(videoObjectUrl);
      videoObjectUrl = null;
    }

    playerpreviewDiv.replaceChildren();
    placeholderP.textContent = message;
    placeholderP.hidden = false;
  }

  function getYouTubeId(url) {
    try {
      const parsed = new URL(url);
      const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

      let id = "";

      if (host === "youtu.be") {
        id = parsed.pathname.split("/")[1];
      } else if (
        ["youtube.com", "m.youtube.com", "youtube-nocookie.com"].includes(host)
      ) {
        if (parsed.pathname === "/watch") {
          id = parsed.searchParams.get("v");
        } else {
          const match = parsed.pathname.match(
            /^\/(?:embed|shorts|live|v)\/([^/?]+)/,
          );

          id = match ? match[1] : "";
        }
      }

      return /^[a-zA-Z0-9_-]{11}$/.test(id) ? id : null;
    } catch (error) {
      return null;
    }
  }

  function getEmbedUrl(value, url) {
    try {
      const parsed = new URL(url);

      if (value === "rumble") {
        const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

        if (host !== "rumble.com") return null;

        // Nur offizielle Rumble-Embed-URLs akzeptieren
        const match = parsed.pathname.match(/^\/embed\/([a-zA-Z0-9]+)\/?$/);

        if (!match) return null;

        return {
          type: "iframe",
          url: parsed.origin + parsed.pathname + parsed.search,
        };
      }

      if (value === "youtube") {
        const id = getYouTubeId(url);

        return id
          ? {
              type: "iframe",
              url: "https://www.youtube-nocookie.com/embed/" + id,
            }
          : null;
      }

      if (value === "odysee") {
        const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

        if (host !== "odysee.com") return null;

        let path = decodeURIComponent(parsed.pathname).replace(
          /^\/+|\/+$/g,
          "",
        );

        if (path.startsWith("$/embed/")) {
          return {
            type: "iframe",
            url: "https://odysee.com/" + path,
          };
        }

        if (!path || (path.startsWith("@") && !path.includes("/"))) {
          return null;
        }

        if (!/:[a-zA-Z0-9]+$/.test(path)) {
          return null;
        }

        return {
          type: "iframe",
          url: "https://odysee.com/$/embed/" + path,
        };
      }
    } catch (error) {
      return null;
    }

    return null;
  }
  async function getVideoDimensions(source) {
    const video = document.createElement("video");

    try {
      video.preload = "metadata";

      const url = source instanceof File ? URL.createObjectURL(source) : source;

      if (source instanceof File) {
        video.src = url;
      } else {
        video.src = source;
      }

      const dimensions = await new Promise((resolve, reject) => {
        video.onloadedmetadata = () =>
          resolve({
            width: video.videoWidth,
            height: video.videoHeight,
          });

        video.onerror = () =>
          reject(new Error("Videometadaten konnten nicht gelesen werden"));
      });

      return {
        ...dimensions,
        ratio: dimensions.width / dimensions.height,
      };
    } finally {
      if (source instanceof File && video.src) {
        URL.revokeObjectURL(video.src);
      }

      video.remove();
    }
  }
  async function loadExistingVideoDimensions() {
    const videoUrl = previewContainer?.dataset.videoUrl || "";

    if (!videoUrl) return;

    try {
      const dimensions = await getVideoDimensions(videoUrl);

      console.log("Vorhandenes Videoformat:", dimensions);

      document.getElementById("hk_video_width").value = dimensions.width;

      document.getElementById("hk_video_height").value = dimensions.height;

      document.getElementById("hk_video_ratio").value =
        dimensions.ratio.toFixed(6);

      document.getElementById("hk-video-dimensions").textContent =
        `${dimensions.width} × ${dimensions.height} px`;
    } catch (error) {
      console.error("Videometadaten konnten nicht gelesen werden:", error);
    }
  }
  function updatePreview() {
    console.log("=== Making-of Vorschau ===");
    console.log("Provider:", providerSelect.value);
    console.log("Video URL:", previewContainer?.dataset.videoUrl);
    console.log("Poster URL:", previewContainer?.dataset.posterUrl);
    console.log("Video-Objekt-URL:", videoObjectUrl);
    console.log("createMakingOfPlayer:", typeof HolzPlayer);

    const providername = providerSelect.value;
    const url = videoUrlInput?.value.trim() || "";

    // Selbst gehostetes Video
    if (providername === "self") {
      const file = videofileInput?.files[0];
      let videoUrl = previewContainer?.dataset.videoUrl || "";
      if (file) {
        if (videoObjectUrl) {
          URL.revokeObjectURL(videoObjectUrl);
        }
        videoObjectUrl = URL.createObjectURL(file);
        videoUrl = videoObjectUrl;
      } else {
        if (videoObjectUrl) {
          URL.revokeObjectURL(videoObjectUrl);
          videoObjectUrl = null;
        }
      }

      if (!videoUrl) {
        clearPreview("Bitte eine Videodatei auswählen.");
        return;
      }

      playerpreviewDiv.replaceChildren();

      const posterUrl =
        thumbnailfileInputObjectUrl ||
        previewContainer?.dataset.posterUrl ||
        "";

      const playbutton = document.getElementById(
        "hk_making_of_show_play_button",
      )?.checked
        ? hkMakingOf.playbuttonUrl
        : null;

      let videoPlayer = new HolzPlayer(
        videoUrl,
        posterUrl,
        hkMakingOf.svgplaybutton,
      );

      playerpreviewDiv.appendChild(videoPlayer.element);

      videoPlayer.element.style.width = "100%";
      videoPlayer.element.style.display = "block";
      videoPlayer.element.style.minHeight = "200px";

      const wrapper = videoPlayer.element.querySelector(
        ".hk-video-poster-wrapper",
      );
      const poster = videoPlayer.element.querySelector(".hk-video-poster");
      const button = videoPlayer.element.querySelector(".hk-video-playbutton");

      placeholderP.hidden = true;

      return;
    }

    // Externe Video-URL
    if (videoObjectUrl) {
      URL.revokeObjectURL(videoObjectUrl);
      videoObjectUrl = null;
    }

    if (!url) {
      clearPreview();
      return;
    }

    const embed = getEmbedUrl(value, url);

    if (!embed) {
      clearPreview("Die Video-URL konnte nicht erkannt werden.");
      return;
    }

    playerpreviewDiv.replaceChildren();

    const iframe = document.createElement("iframe");
    iframe.src = embed.url;
    iframe.width = "100%";
    iframe.height = "360";
    iframe.allowFullscreen = true;
    iframe.allow =
      "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";

    playerpreviewDiv.appendChild(iframe);
    placeholderP.hidden = true;
  }

  // --------------------------------------------------
  // Event-Listener
  // --------------------------------------------------

  // Poster geändert
  thumbnailfileInput?.addEventListener("change", function () {
    const file = this.files[0];

    if (!file) return;

    const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

    if (!allowedTypes.includes(file.type)) {
      alert("Bitte eine JPG-, PNG- oder WebP-Datei auswählen.");
      this.value = "";
      return;
    }

    if (thumbnailfileInputObjectUrl) {
      URL.revokeObjectURL(thumbnailfileInputObjectUrl);
    }

    thumbnailfileInputObjectUrl = URL.createObjectURL(file);

    const img = document.createElement("img");
    img.src = thumbnailfileInputObjectUrl;
    img.alt = "Neue Bildvorschau";
    img.style.cssText = "max-width:240px;height:auto;display:block;";

    thumbnailpreviewDiv.replaceChildren(img);
  });

  // Provider geändert
  providerSelect.addEventListener("change", () => updateProvider(true));

  //
  videoUrlInput?.addEventListener("input", updatePreview);

  videofileInput?.addEventListener("change", async function () {
    const file = this.files[0];

    if (!file) return;

    try {
      const dimensions = await getVideoDimensions(file);

      console.log("Videoformat:", dimensions);

      document.getElementById("hk_video_width").value = dimensions.width;

      document.getElementById("hk_video_height").value = dimensions.height;

      document.getElementById("hk_video_ratio").value =
        dimensions.ratio.toFixed(6);

      document.getElementById("hk-video-dimensions").textContent =
        `${dimensions.width} × ${dimensions.height} px`;

      updatePreview();
    } catch (error) {
      console.error("Videometadaten konnten nicht gelesen werden:", error);

      updatePreview();
    }
  });
  updateProvider();
  if (providerSelect.value === "self") {
    loadExistingVideoDimensions();
  }
  // Object-URLs beim Verlassen freigeben
  window.addEventListener("beforeunload", () => {
    if (videoObjectUrl) {
      URL.revokeObjectURL(videoObjectUrl);
    }
    if (thumbnailfileInputObjectUrl) {
      URL.revokeObjectURL(thumbnailfileInputObjectUrl);
    }
  });
});
