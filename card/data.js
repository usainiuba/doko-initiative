/*
=====================================================================
 DOKO INA MAFITA - CARD GENERATOR: EDITABLE SETTINGS
 Change positions, messages, LGAs and colours here. No other file needs editing.
=====================================================================
*/
(typeof window !== 'undefined' ? window : globalThis).CARD_DATA = {

  brand: {
    name: 'Doko Ina Mafita',
    title: 'Digital Membership Card Generator',
    tagline: 'Ilimi \u2022 Taimako \u2022 Ha\u0257in Kai',
    colors: {
      primary: '#064B2E',
      secondary: '#087443',
      deep: '#032D1C',
      gold: '#D9A441',
      goldLight: '#F2D27A',
      white: '#FFFFFF',
      muted: '#A8C5B2'
    }
  },

  features: {
    requirePhoto: true,        // false = a card can be downloaded without a photograph
    allowCustomFooter: false   // true  = members may type their own footer message
  },

  limits: { maxPhotoMB: 12, minPhotoPixels: 200 },

  // The card is for ONE state. Only this state's Local Government Areas are offered.
  state: 'Jigawa',
  lgas: [
    'Auyo', 'Babura', 'Biriniwa', 'Birnin Kudu', 'Buji', 'Dutse', 'Gagarawa', 'Garki', 'Gumel', 'Guri',
    'Gwaram', 'Gwiwa', 'Hadejia', 'Jahun', 'Kafin Hausa', 'Kaugama', 'Kazaure', 'Kiri Kasama', 'Kiyawa',
    'Maigatari', 'Malam Madori', 'Miga', 'Ringim', 'Roni', 'Sule Tankarkar', 'Taura', 'Yankwashi'
  ],

  // POSITIONS: add / remove / rename / reorder lines freely.
  //   id       unique short code (letters, numbers, dashes)
  //   label    text shown in the list and printed on the card
  //   official true  -> the "official position" footer message is suggested
  //   custom   true  -> shows a box where the member types their own position
  positions: [
    { id: 'chairman', label: 'Chairman', official: true },
    { id: 'patron', label: 'Patron', official: true },
    { id: 'special-senior-adviser-1', label: 'Special Senior Adviser 1', official: true },
    { id: 'special-senior-adviser-2', label: 'Special Senior Adviser 2', official: true },
    { id: 'director-social-media-1', label: 'Director, Social Media 1', official: true },
    { id: 'director-social-media-2', label: 'Director, Social Media 2', official: true },
    { id: 'pro-1', label: 'Public Relations Officer (PRO) 1', official: true },
    { id: 'pro-2', label: 'Public Relations Officer (PRO) 2', official: true },
    { id: 'admin', label: 'Admin', official: true },
    { id: 'secretary', label: 'Secretary', official: true },
    { id: 'assistant-secretary', label: 'Assistant Secretary', official: true },
    { id: 'treasurer', label: 'Treasurer', official: true },
    { id: 'financial-secretary', label: 'Financial Secretary', official: true },
    { id: 'organising-secretary', label: 'Organising Secretary', official: true },
    { id: 'welfare-officer', label: 'Welfare Officer', official: true },
    { id: 'youth-coordinator', label: 'Youth Coordinator', official: true },
    { id: 'women-coordinator', label: 'Women Coordinator', official: true },
    { id: 'media-team', label: 'Media Team', official: true },
    { id: 'community-member', label: 'Community Member', official: false },
    { id: 'other', label: 'Other / Custom Position', official: true, custom: true }
  ],

  // FOOTER MESSAGES printed at the bottom of the card
  mottos: [
    { id: 'official', text: 'Akidar Mu Cigaban Yankin Mu', hint: 'For members who hold an official position' },
    { id: 'member', text: 'Ina Goyon Bayan Tafiyar Doko Ina Mafita', hint: 'For ordinary community members' }
  ]
};
