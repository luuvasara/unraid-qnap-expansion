# Changelog

Copied by the build from the <CHANGES> block of qnap-expansion.plg; edit the .plg, not this file.

## 2026.12.11a
- The plugin file names its issue tracker (support=), so the Plugins page can link to it.
- The package carries its description: installing it now shows what the plugin is for under "PACKAGE DESCRIPTION:" instead of an empty heading.
- Shared plugin kit updated (139ebb6): the drive map behind the bay view finds each drive by an id that does not change (WWN, NVMe id, else model and serial) and knows more of its names. Nothing to set.

## 2026.11.09a
- Enclosures: the unit is drawn as it looks. Front: the trays stand upright where they sit (HDD9-HDD12 top left, the four SSD trays under the LCD, HDD1-HDD8 along the bottom), with the LCD, its buttons, the status LEDs and the drive LED strip. Rear: the three fans, the switches and the four SFF-8088 ports, each with the bays it feeds and the drives the server sees through it. Each tray shows its bay, temperature, drive, Unraid slot and state; a drive being located is outlined. LEDs, fans and switches are drawn but not read.
- Main page bay labels now also show for unassigned drives (Unassigned Devices puts a "Clear Disk" link after the drive name, which hid the label).

## 2026.11.08b
- Enclosures tab: the cabling form no longer upsets the numbering of the tabs that follow it.

## 2026.11.08a
- First version. Utilities, QNAP Expansion, for a QNAP TL-D1600S on its QXP-1600eS-A1164 card.
- Status tab: whether the card is found (by its PCI ids and QNAP subsystem), runs on the standard ahci driver, its PCIe links run at the speed and width both ends can do, its PCIe error counters, the SATA link of each drive, and whether the cabling is confirmed. What the server cannot reach of the enclosure (fans, LEDs, firmware) is said plainly.
- Enclosures tab: a front view as the bays are labelled (HDD1-HDD12, SSD1-SSD4) with the drive in each bay and its Unraid slot, temperature and state as Unraid last read them (no drive is woken); the bay table with SMART health and Locate; the PCIe links.
- Locate reads one drive for 20 seconds so its activity light flashes. It only reads, and asks first when the drive is in standby.
- Cabling: which controller feeds which group of bays depends on how the four cables are plugged. The bays follow a measured unit until you confirm yours with Locate; the confirmation is kept on the flash drive.
