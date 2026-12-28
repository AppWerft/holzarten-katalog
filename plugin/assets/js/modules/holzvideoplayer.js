import PlaybuttonGenerator from "./playbutton-generator.js";

export default class HolzVideoplayer {
  static stylesAdded = false;
  constructor(
    videoUrl,
    posterUrl,
    playbuttonsettings,
    watermarksettings,
    maxwidth = 640,
  ) {
    console.log("watermarksettings?.url", watermarksettings?.url);
    this.watermarkUrl = watermarksettings?.url || "";
    this.videoUrl = videoUrl;
    this.posterUrl = posterUrl;
    this.addStyles();

    // Playbutton erzeugen
    this.playbutton = document.createElement("div");
    this.playbutton.className = "hk-video-playbutton";

    // Playbutton erzeugen
    const generator = new PlaybuttonGenerator({
      settings: playbuttonsettings,
    });

    this.playbutton = document.createElement("div");
    this.playbutton.className = "hk-video-playbutton";
    this.playbutton.appendChild(generator.create());

    // Container
    this.element = document.createElement("div");
    this.element.className = "hk-video-preview";

    if (videoUrl) {
      this.source = document.createElement("source");
      this.source.src = videoUrl;
      this.video = document.createElement("video");
      this.video.controls = true;
      this.video.preload = "none";
      this.video.style.display = "none";
      this.video.appendChild(this.source);
    }
    // Poster-Wrapper
    this.wrapper = document.createElement("div");
    this.wrapper.className = "hk-video-poster-wrapper";

    // Poster
    this.poster = document.createElement("img");
    this.poster.className = "hk-video-poster";

    this.wrapper.appendChild(this.poster);
    this.wrapper.appendChild(this.playbutton);
    if (this.video) this.element.appendChild(this.video);
    this.element.appendChild(this.wrapper);

    this.setVideourl(videoUrl);
    this.setPosterurl(posterUrl);

    this.watermark = document.createElement("div");
    this.watermark.className = "hk-video-watermark";
    this.watermark.style.display = "none";

    const watermarkImage = document.createElement("img");
    watermarkImage.src = this.watermarkUrl;
    watermarkImage.alt = "";

    this.watermark.appendChild(watermarkImage);
    this.element.appendChild(this.watermark);

    this.setWatermarkSettings(watermarksettings);
    this.addEvents();
  }

  // --------------------------------------------------
  // CSS nur einmal einfügen
  // --------------------------------------------------

  addStyles() {
    if (HolzVideoplayer.stylesAdded) return;

    const style = document.createElement("style");

    style.textContent = `
            .hk-video-preview {
              position: relative;
              width: 100%;
              max-width: 100%;
              box-sizing: border-box;
          }

            .hk-video-preview video {
                display: block;
                width: 100%;
                height: auto;
            }

            .hk-video-poster-wrapper {
                position: relative;
                width: 100%;
                cursor: pointer;
                z-index: 10;
            }

            .hk-video-poster {
                display: block;
                width: 100%;
                height: auto;
            }

            .hk-video-playbutton {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                object-fit: contain;
                pointer-events: none;
                z-index: 11;
            }
                .hk-video-watermark {
                  position: absolute;
                  right: 3%;
                  bottom: 0!important;
                  z-index: 12;
                  width: 64px;
                  opacity: 0.2;
                  pointer-events: none;
              }

              .hk-video-watermark img {
                  display: block;
                  width: 100%;
                  height: auto;
              }
        `;

    document.head.appendChild(style);
    HolzVideoplayer.stylesAdded = true;
  }
  setWatermarkSettings(settings = {}) {
    const { width = 15, opacity = 0.7, x = 85, y = 85 } = settings;

    Object.assign(this.watermark.style, {
      position: "absolute",
      left: `${x}%`,
      top: `${y}%`,
      width: `${width}%`,
      maxWidth: "100%",
      maxHeight: "100%",
      opacity: opacity,
      transform: "translate(-50%, -50%)",
      zIndex: "12",
      pointerEvents: "none",
      boxSizing: "border-box",
    });
  }
  // --------------------------------------------------
  // Events
  // --------------------------------------------------

  addEvents() {
    if (this.video) {
      this.video.addEventListener("pause", () => {
        this.watermark.style.display = "none";
        console.log("PAUSE");
        if (!this.video.ended) {
          this.showPoster();
        }
      });

      this.video.addEventListener("play", () => {
        console.log("PLAY");
        this.wrapper.style.display = "none";
        this.watermark.style.display = "block";
      });

      this.video.addEventListener("ended", () => {
        this.showPoster();
        this.watermark.style.display = "none";
      });

      this.wrapper.addEventListener("click", () => {
        console.log("CLICK");
        this.wrapper.style.display = "none";
        this.video.style.display = "block";

        this.video.play().catch((error) => {
          this.wrapper.style.display = "block";
          this.video.style.display = "none";
        });
      });
    }
  }

  // --------------------------------------------------
  // Poster anzeigen
  // --------------------------------------------------

  showPoster() {
    this.wrapper.style.position = "absolute";
    this.wrapper.style.inset = "0";
    this.wrapper.style.display = "block";
  }

  // --------------------------------------------------
  // Video-URL
  // --------------------------------------------------

  setVideourl(url) {
    if (this.source) {
      this.source.src = url;
      this.video.load();
    }
  }

  // --------------------------------------------------
  // Poster-URL
  // --------------------------------------------------

  setPosterurl(url) {
    this.poster.src = url || "";
    this.poster.style.display = url ? "block" : "none";
    if (this.video) this.video.poster = url || "";

    if (url) {
      this.wrapper.style.display = "block";
      this.video.style.display = "none";

      this.enablePlaybutton();
    } else {
      this.wrapper.style.display = "none";
      if (this.video) this.video.style.display = "block";
    }
  }

  // --------------------------------------------------
  // Playbutton
  // --------------------------------------------------

  enablePlaybutton() {
    if (!this.playbutton.querySelector("svg")) {
      return;
    }

    this.playbutton.style.display = "block";
  }

  disablePlaybutton() {
    this.playbutton.style.display = "none";
  }

  // --------------------------------------------------
  // Aufräumen
  // --------------------------------------------------

  destroy() {
    this.video.pause();
    this.video.removeAttribute("src");
    this.video.load();

    this.element.remove();
  }
}
