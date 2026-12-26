import { useState } from 'react';
import { Pressable, StyleSheet, Text } from 'react-native';
import Svg, { Path } from 'react-native-svg';

import { OptionList } from '@/components/controls';
import { colors } from '@/theme';

type Props = { options: string[]; value: string; onChange: (value: string) => void };

/** "Filter By Status" button with the white triangle of the collector prototypes. The first option means no filter. */
export function FilterButton({ options, value, onChange }: Props) {
  const [isOpen, setIsOpen] = useState(false);

  return (
    <>
      <Pressable accessibilityRole="button" onPress={() => setIsOpen(true)} style={styles.button}>
        <Text style={styles.text}>{value === options[0] ? 'Filter By Status' : `Status: ${value}`}</Text>
        <Svg width={34} height={22} viewBox="0 0 34 22">
          <Path d="M1 1h32L17 21z" fill={colors.white} stroke={colors.line} />
        </Svg>
      </Pressable>
      <OptionList
        visible={isOpen}
        title="Filter By Status"
        options={options}
        selected={value}
        onClose={() => setIsOpen(false)}
        onSelect={onChange}
      />
    </>
  );
}

const styles = StyleSheet.create({
  button: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    minHeight: 46,
    paddingHorizontal: 6,
    borderWidth: 1.5,
    borderColor: colors.greenLine,
    borderRadius: 6,
  },
  text: { color: colors.yellow, fontSize: 17, fontWeight: '700' },
});
