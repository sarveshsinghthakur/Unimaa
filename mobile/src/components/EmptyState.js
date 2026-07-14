import React from 'react';
import { View, Text, StyleSheet } from 'react-native';

const EmptyState = ({ isSearch }) => {
  return (
    <View style={styles.container}>
      <Text style={styles.icon}>{isSearch ? '🔍' : '📭'}</Text>
      <Text style={styles.title}>
        {isSearch ? 'No Results Found' : 'Your Feed is Empty'}
      </Text>
      <Text style={styles.subtitle}>
        {isSearch 
          ? "Try a different search term or check your spelling."
          : "Follow more people to see their authentic updates here."}
      </Text>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 32,
    marginTop: 60,
  },
  icon: {
    fontSize: 48,
    marginBottom: 16,
  },
  title: {
    color: '#FFFFFF',
    fontSize: 20,
    fontWeight: 'bold',
    marginBottom: 8,
  },
  subtitle: {
    color: '#8B8B9E',
    fontSize: 15,
    textAlign: 'center',
    lineHeight: 22,
  }
});

export default EmptyState;
