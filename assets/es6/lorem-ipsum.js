// node_modules/lorem-ipsum/dist/index.js
var FORMAT_HTML = "html";
var FORMAT_PLAIN = "plain";
var FORMATS = [FORMAT_HTML, FORMAT_PLAIN];
var LINE_ENDINGS = {
  POSIX: `
`,
  WIN32: `\r
`
};
var WORDS = [
  "ad",
  "adipisicing",
  "aliqua",
  "aliquip",
  "amet",
  "anim",
  "aute",
  "cillum",
  "commodo",
  "consectetur",
  "consequat",
  "culpa",
  "cupidatat",
  "deserunt",
  "do",
  "dolor",
  "dolore",
  "duis",
  "ea",
  "eiusmod",
  "elit",
  "enim",
  "esse",
  "est",
  "et",
  "eu",
  "ex",
  "excepteur",
  "exercitation",
  "fugiat",
  "id",
  "in",
  "incididunt",
  "ipsum",
  "irure",
  "labore",
  "laboris",
  "laborum",
  "Lorem",
  "magna",
  "minim",
  "mollit",
  "nisi",
  "non",
  "nostrud",
  "nulla",
  "occaecat",
  "officia",
  "pariatur",
  "proident",
  "qui",
  "quis",
  "reprehenderit",
  "sint",
  "sit",
  "sunt",
  "tempor",
  "ullamco",
  "ut",
  "velit",
  "veniam",
  "voluptate"
];
var capitalize = (value) => value.charAt(0).toUpperCase() + value.slice(1);
var makeArrayOfLength = (length = 0) => Array.from({ length }, (_, index) => index);
var Generator = class {
  constructor({
    sentencesPerParagraph = { max: 7, min: 3 },
    wordsPerSentence = { max: 15, min: 5 },
    random,
    words = WORDS
  } = {}) {
    if (sentencesPerParagraph.min > sentencesPerParagraph.max) {
      throw new Error(`Minimum number of sentences per paragraph (${sentencesPerParagraph.min}) cannot exceed maximum (${sentencesPerParagraph.max}).`);
    }
    if (wordsPerSentence.min > wordsPerSentence.max) {
      throw new Error(`Minimum number of words per sentence (${wordsPerSentence.min}) cannot exceed maximum (${wordsPerSentence.max}).`);
    }
    this.sentencesPerParagraph = sentencesPerParagraph;
    this.words = words;
    this.wordsPerSentence = wordsPerSentence;
    this.random = random || Math.random;
  }
  generateRandomInteger(min, max) {
    return Math.floor(this.random() * (max - min + 1) + min);
  }
  generateRandomWords(num) {
    const { min, max } = this.wordsPerSentence;
    const length = num || this.generateRandomInteger(min, max);
    return makeArrayOfLength(length).reduce((accumulator) => `${this.pluckRandomWord()} ${accumulator}`, "").trim();
  }
  generateRandomSentence(num) {
    return `${capitalize(this.generateRandomWords(num))}.`;
  }
  generateRandomParagraph(num) {
    const { min, max } = this.sentencesPerParagraph;
    const length = num || this.generateRandomInteger(min, max);
    return makeArrayOfLength(length).reduce((accumulator) => `${this.generateRandomSentence()} ${accumulator}`, "").trim();
  }
  pluckRandomWord() {
    const index = this.generateRandomInteger(0, this.words.length - 1);
    return this.words[index];
  }
};
var generator_default = Generator;
var isReactNative = () => {
  try {
    return navigator.product === "ReactNative";
  } catch (e) {
    return false;
  }
};
var isNodeCompatible = () => typeof process !== "undefined" && typeof process.platform === "string";
var isWindows = () => {
  try {
    return process.platform === "win32";
  } catch (e) {
    return false;
  }
};
var LoremIpsum = class {
  constructor(options = {}, format = FORMAT_PLAIN, suffix) {
    if (FORMATS.indexOf(format.toLowerCase()) === -1) {
      throw new Error(`${format} is an invalid format. Please use ${FORMATS.join(" or ")}.`);
    }
    this.format = format;
    this.generator = new generator_default(options);
    this.suffix = suffix;
  }
  getLineEnding() {
    if (this.suffix) {
      return this.suffix;
    }
    if (!isReactNative() && isNodeCompatible() && isWindows()) {
      return LINE_ENDINGS.WIN32;
    }
    return LINE_ENDINGS.POSIX;
  }
  formatString(value) {
    if (this.format === FORMAT_HTML) {
      return `<p>${value}</p>`;
    }
    return value;
  }
  formatStrings(values) {
    return values.map((value) => this.formatString(value));
  }
  generateWords(num) {
    return this.formatString(this.generator.generateRandomWords(num));
  }
  generateSentences(num) {
    return this.formatString(this.generator.generateRandomParagraph(num));
  }
  generateParagraphs(num) {
    return this.formatStrings(Array.from({ length: num }, () => this.generator.generateRandomParagraph())).join(this.getLineEnding());
  }
};
export {
  LoremIpsum
};
